"""The hide and description choices: the block editor panel and the classic editor box save the same values."""
import re
from kit import *

reset_state()
admin = Client()
check("admin logged in", admin.login())
nonce = admin.get("/wp-admin/admin-ajax.php?action=rest-nonce")[2].strip()
site = anon()


def route(pid, query=""):
    return "/?rest_route=/wp/v2/pages/%d%s" % (pid, query)


def read(pid):
    return json.loads(admin.get(route(pid, "&context=edit"), headers={"X-WP-Nonce": nonce})[2]).get("agentwelcome")


def save(pid, choices, client=admin, headers=None):
    headers = {"X-WP-Nonce": nonce} if headers is None else headers
    return client.req(route(pid), data=json.dumps({"agentwelcome": choices}).encode(), method="POST", headers=dict(headers, **{"Content-Type": "application/json"}))[0]


def meta(pid, key):
    return jphp("echo json_encode( get_post_meta( %d, '%s', false ) );" % (pid, key))


def edit_screen(pid):
    return admin.get("/wp-admin/post.php?post=%d&action=edit" % pid)[2]


try:
    set_env(no_cron=True)
    pid = create_page("Ed Page", post_name="integ-ed-page")

    print("--- the REST field the panel uses")
    check("it starts empty", read(pid) == {"exclude": False, "description": ""}, read(pid))
    check("visitors do not get it", "agentwelcome" not in json.loads(site.get(route(pid))[2]))
    check("a visitor cannot save it", save(pid, {"exclude": True}, site, {}) in (401, 403) and meta(pid, "_agentwelcome_exclude") == [])
    check("saving works", save(pid, {"exclude": True, "description": "From the <b>panel</b> \\ here"}) == 200)
    check("it is stored as the box stores it", meta(pid, "_agentwelcome_exclude") == ["1"] and meta(pid, "_agentwelcome_description") == ["From the panel \\ here"], (meta(pid, "_agentwelcome_exclude"), meta(pid, "_agentwelcome_description")))
    check("a hidden page is not served", site.get("/integ-ed-page.md")[0] == 404)
    check("a choice that is not sent is kept", save(pid, {"exclude": False}) == 200 and read(pid) == {"exclude": False, "description": "From the panel \\ here"}, read(pid))
    check("showing it again removes the value", meta(pid, "_agentwelcome_exclude") == [])
    check("an empty description is removed", save(pid, {"description": ""}) == 200 and meta(pid, "_agentwelcome_description") == [])
    check("a wrong type is refused", save(pid, {"exclude": "perhaps"}) == 400)

    print("--- the block editor")
    page = edit_screen(pid)
    check("it loads the panel", "agentwelcome-editor-panel-js" in page and "window.agentwelcomePanel" in page)
    check("the box keeps the status only, so it cannot put old values back", "AgentWelcome status" in page and "data-agentwelcome-box" in page and 'name="agentwelcome_exclude"' not in page and "agentwelcome_nonce" not in page)

    print("--- the classic editor")
    wpcli("option", "update", "kit_classic_editor", "1")
    page = edit_screen(pid)
    check("the box has the fields and no panel is loaded", 'name="agentwelcome_exclude"' in page and 'name="agentwelcome_description"' in page and "agentwelcome-editor-panel-js" not in page)
    form_nonce = re.search(r'id="_wpnonce" name="_wpnonce" value="([^"]+)"', page).group(1)
    box_nonce = re.search(r'name="agentwelcome_nonce" value="([^"]+)"', page).group(1)
    admin.req("/wp-admin/post.php", {"action": "editpost", "post_ID": pid, "post_type": "page", "post_title": "Ed Page", "content": "<p>Probe content.</p>", "_wpnonce": form_nonce, "agentwelcome_nonce": box_nonce, "agentwelcome_exclude": "1", "agentwelcome_description": "From the box"})
    check("what the box saves is what the panel reads", read(pid) == {"exclude": True, "description": "From the box"}, read(pid))
    wpcli("option", "delete", "kit_classic_editor")

    print("--- the setting that hides the controls")
    wpcli("option", "update", "agentwelcome_settings", '{"show_meta_box":false}', "--format=json")
    page = edit_screen(pid)
    check("hides the panel and the box", "agentwelcome-editor-panel-js" not in page and "data-agentwelcome-box" not in page)
finally:
    wpcli("option", "delete", "kit_classic_editor")
    wpcli("option", "delete", "agentwelcome_settings")
    clear_env()

done("editor")
