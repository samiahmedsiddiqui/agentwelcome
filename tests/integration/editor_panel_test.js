// Runs assets/js/editor-panel.js against stand-ins for the block editor packages.
const fs = require('fs');
const path = require('path');

const SCRIPT = process.env.PANEL_JS || path.join(__dirname, 'wp-test', 'wp', 'wp-content', 'plugins', 'agentwelcome', 'assets', 'js', 'editor-panel.js');
const STRINGS = { title: 'T', hide: 'E', description: 'D', help: 'H' };

let pass = 0;
let fail = 0;
const check = (name, ok, extra = '') => { ok ? pass++ : fail++; console.log((ok ? 'ok   ' : 'FAIL ') + name + (ok ? '' : '  ' + extra)); };

// Loads the script and returns the registered component, with the edits it makes.
const load = (where, attribute) => {
	const state = { edits: [], plugin: null };
	const wp = {
		plugins: { registerPlugin: (name, settings) => { state.plugin = settings.render; } },
		element: { createElement: (type, props, ...children) => ({ type, props, children }) },
		components: { CheckboxControl: 'checkbox', TextareaControl: 'textarea' },
		data: {
			useSelect: (map) => map(() => ({ getEditedPostAttribute: () => attribute })),
			useDispatch: () => ({ editPost: (edit) => state.edits.push(edit) }),
		},
	};
	if (where) { wp[where] = { PluginDocumentSettingPanel: 'panel-of-' + where }; }
	new Function('window', fs.readFileSync(SCRIPT, 'utf8'))({ wp, agentwelcomePanel: STRINGS });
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
check('before WordPress 6.6 it uses the panel of wp.editPost', load('editPost', { hidden: true, description: '' }).plugin().type === 'panel-of-editPost');
check('nothing shows for a page without the field', load('editor', undefined).plugin() === null);
check('nothing is registered without a panel to use', load(null, {}).plugin === null);

console.log(`EDITOR PANEL RESULT: ${pass} passed, ${fail} failed`);
process.exit(fail ? 1 : 0);
