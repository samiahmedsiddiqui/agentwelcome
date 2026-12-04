// Runs assets/js/editor-panel.js, and the box script that listens to it, against stand-ins for the block editor packages.
const fs = require('fs');
const path = require('path');

const SCRIPT = process.env.PANEL_JS || path.join(__dirname, 'wp-test', 'wp', 'wp-content', 'plugins', 'agentwelcome', 'assets', 'js', 'editor-panel.js');
const STRINGS = { title: 'T', hide: 'E', description: 'D', help: 'H' };

let pass = 0;
let fail = 0;
const check = (name, ok, extra = '') => { ok ? pass++ : fail++; console.log((ok ? 'ok   ' : 'FAIL ') + name + (ok ? '' : '  ' + extra)); };

// Loads the script and returns the registered component, with the edits it makes.
const load = (where, attribute) => {
	const state = { edits: [], events: [], plugin: null, saving: false, autosaving: false };
	const ref = { current: false };
	const wp = {
		plugins: { registerPlugin: (name, settings) => { state.plugin = settings.render; } },
		element: {
			createElement: (type, props, ...children) => ({ type, props, children }),
			useRef: () => ref,
			useEffect: (run) => run(),
		},
		components: { CheckboxControl: 'checkbox', TextareaControl: 'textarea' },
		data: {
			useSelect: (map) => map(() => ({ getEditedPostAttribute: () => attribute, isSavingPost: () => state.saving, isAutosavingPost: () => state.autosaving })),
			useDispatch: () => ({ editPost: (edit) => state.edits.push(edit) }),
		},
	};
	if (where) { wp[where] = { PluginDocumentSettingPanel: 'panel-of-' + where }; }
	class CustomEvent { constructor(type) { this.type = type; } }
	new Function('window', 'document', fs.readFileSync(SCRIPT, 'utf8'))({ wp, agentwelcomePanel: STRINGS, CustomEvent }, { dispatchEvent: (event) => state.events.push(event.type) });
	return state;
};

let panel = load('editor', { hidden: false, description: 'Old' });
let tree = panel.plugin();
const [wrapper, text] = tree.children;
const box = wrapper.children[0];
check('it uses the panel of wp.editor', tree.type === 'panel-of-editor' && tree.props.title === 'T');
check('the controls show the saved choices', box.props.checked === false && text.props.value === 'Old' && text.props.help === 'H');
box.props.onChange(true);
text.props.onChange('New');
check('ticking the box edits the page and keeps the description', JSON.stringify(panel.edits[0]) === JSON.stringify({ agentwelcome: { hidden: true, description: 'Old' } }), JSON.stringify(panel.edits[0]));
check('typing edits the page and keeps the box', JSON.stringify(panel.edits[1]) === JSON.stringify({ agentwelcome: { hidden: false, description: 'New' } }), JSON.stringify(panel.edits[1]));
// Renders the panel as the editor goes through the given states, and counts the announcements.
const saves = (...states) => {
	const run = load('editor', { hidden: false, description: '' });
	states.forEach(([saving, autosaving]) => { run.saving = saving; run.autosaving = autosaving; run.plugin(); });
	return run.events;
};
check('a finished save is announced once', JSON.stringify(saves([false, false], [true, false], [true, false], [false, false], [false, false])) === JSON.stringify(['agentwelcome:saved']));
check('an autosave is not', saves([false, false], [true, true], [false, false]).length === 0);
check('before WordPress 6.6 it uses the panel of wp.editPost', load('editPost', { hidden: true, description: '' }).plugin().type === 'panel-of-editPost');
check('nothing shows for a page without the field', load('editor', undefined).plugin() === null);
check('nothing is registered without a panel to use', load(null, {}).plugin === null);

const boxTest = async () => {
	const listeners = {};
	const element = () => ({ attrs: {}, textContent: '', disabled: false, hidden: true, setAttribute(name, value) { this.attrs[name] = value; } });
	const parts = { '.agentwelcome-line': element(), '[data-agentwelcome-label]': element(), '[data-agentwelcome-detail]': element(), '[data-agentwelcome-action="regenerate"]': element(), '[data-agentwelcome-action="clear"]': element(), '[data-agentwelcome-verify]': element() };
	const box = { getAttribute: () => '/agentwelcome/v1/pages/7', querySelector: (selector) => parts[selector] };
	const requests = [];
	const apiFetch = (request) => { requests.push(request); return Promise.resolve({ state: 'stale', label: 'Out of date', detail: 'Soon.', can_regenerate: true, can_clear: false }); };
	new Function('window', 'document', fs.readFileSync(path.join(path.dirname(SCRIPT), 'editor.js'), 'utf8'))({ wp: { apiFetch } }, { addEventListener: (type, run) => { listeners[type] = run; }, querySelectorAll: () => [box] });
	listeners['agentwelcome:saved']();
	await new Promise((resolve) => setImmediate(resolve));
	check('after a save the box reads the status of the page', JSON.stringify(requests) === JSON.stringify([{ path: '/agentwelcome/v1/pages/7' }]), JSON.stringify(requests));
	check('and shows it', parts['[data-agentwelcome-label]'].textContent === 'Out of date' && parts['.agentwelcome-line'].attrs['data-agentwelcome-state'] === 'stale' && parts['[data-agentwelcome-action="clear"]'].disabled === true);
	check('with the link to the check once the page is served', parts['[data-agentwelcome-verify]'].hidden === false);
};

boxTest().then(() => {
	console.log(`EDITOR PANEL RESULT: ${pass} passed, ${fail} failed`);
	process.exit(fail ? 1 : 0);
});
