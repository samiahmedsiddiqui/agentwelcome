"""A multilingual site with the real Polylang plugin: English, French and Arabic."""
import urllib.parse
from kit import *

reset_state()
site = anon()
n = [0]
LANGUAGES = r"""
foreach ( array( array( 'English', 'en', 'en_US', 0, 'us' ), array( 'Français', 'fr', 'fr_FR', 0, 'fr' ), array( 'العربية', 'ar', 'ar', 1, 'sa' ) ) as $order => $l ) {
	$added = PLL()->model->languages->add( array( 'name' => $l[0], 'slug' => $l[1], 'locale' => $l[2], 'rtl' => $l[3], 'term_group' => $order, 'flag' => $l[4] ) );
	if ( is_wp_error( $added ) ) {
		echo $added->get_error_message();
	}
}
"""
SETUP = r"""
$make = function ( $lang, $slug, $title, $body, $type = 'page' ) {
	$id = wp_insert_post( array( 'post_type' => $type, 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => '<p>' . $body . '</p>' ) );
	pll_set_post_language( $id, $lang );
	return $id;
};
$sets = array(
	'home'  => array( 'en' => $make( 'en', 'integ-pll-home', 'Pll Home', 'English home body.' ), 'fr' => $make( 'fr', 'integ-pll-accueil', 'Accueil', 'Corps de la page accueil.' ), 'ar' => $make( 'ar', 'integ-pll-home-ar', 'الرئيسية', 'نص الصفحة الرئيسية.' ) ),
	'about' => array( 'en' => $make( 'en', 'integ-pll-about', 'Pll About', 'English about body.' ), 'fr' => $make( 'fr', 'integ-pll-a-propos', 'A propos', 'Corps de la page a propos.' ), 'ar' => $make( 'ar', 'integ-pll-من-نحن', 'من نحن', 'نص صفحة من نحن.' ) ),
	'blog'  => array( 'en' => $make( 'en', 'integ-pll-blog', 'Pll Blog', 'Blog.' ), 'fr' => $make( 'fr', 'integ-pll-journal', 'Journal', 'Journal.' ) ),
);
for ( $i = 1; $i <= 3; $i++ ) {
	$sets[ 'post' . $i ] = array( 'en' => $make( 'en', 'integ-pll-post-' . $i, 'Pll Post ' . $i, 'Post body ' . $i, 'post' ), 'fr' => $make( 'fr', 'integ-pll-article-' . $i, 'Article ' . $i, 'Texte article ' . $i, 'post' ) );
}
$ids = array();
foreach ( $sets as $name => $set ) {
	pll_save_post_translations( $set );
	foreach ( $set as $lang => $id ) {
		$ids[ $name . '_' . $lang ] = $id;
	}
}
$ids['only_en'] = $make( 'en', 'integ-pll-only-en', 'Only English', 'Not translated.' );
$ids['only_fr'] = $make( 'fr', 'integ-pll-seulement', 'Seulement', 'Pas de traduction.' );
$terms = array();
foreach ( array( 'en' => 'integ-pll-hidden', 'fr' => 'integ-pll-cache' ) as $lang => $slug ) {
	$terms[ $lang ] = wp_insert_term( $slug, 'category' )['term_id'];
	pll_set_term_language( $terms[ $lang ], $lang );
}
pll_save_term_translations( $terms );
wp_set_post_categories( $ids['post1_fr'], array( $terms['fr'] ) );
$ids['term'] = $terms['en'];
$french = PLL()->model->get_language( 'fr' );
$mo     = new PLL_MO();
$mo->import_from_db( $french );
$mo->add_entry( $mo->make_entry( 'Site tagline', 'Slogan du site' ) );
$mo->export_to_db( $french );
echo json_encode( $ids );
"""
CLEANUP = r"""
global $wpdb;
foreach ( $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_name LIKE 'integ-pll-%'" ) as $id ) {
	wp_delete_post( (int) $id, true );
}
foreach ( array( 'integ-pll-hidden', 'integ-pll-cache' ) as $slug ) {
	$term = $wpdb->get_var( $wpdb->prepare( "SELECT term_id FROM {$wpdb->terms} WHERE slug = %s", $slug ) );
	if ( $term ) {
		wp_delete_term( (int) $term, 'category' );
	}
}
if ( function_exists( 'PLL' ) && PLL() ) {
	foreach ( PLL()->model->get_languages_list() as $language ) {
		PLL()->model->languages->delete( $language->term_id );
	}
}
"""
CLEAR = 'global $wpdb; $wpdb->query("DELETE FROM {$wpdb->prefix}agentwelcome_pages"); delete_transient("agentwelcome_out_llms");'


def bust():
    n[0] += 1
    return "?t=%d%d" % (int(time.time() * 1000), n[0])


def get(path, **k):
    return site.get(urllib.parse.quote(path, safe="/%") + bust(), **k)


def url(path):
    return B + urllib.parse.quote(path, safe="/%").lower()


def is_md(code, h):
    return code == 200 and "text/markdown" in h.get("content-type", "")


def plain_404(code, h):
    return code == 404 and "text/plain" in h.get("content-type", "")


def tags(html):
    return re.findall(r'type="text/markdown" href="[^"]*"', html)


def mode(force_lang, hide_default):
    """Changes how Polylang writes the language in addresses."""
    wpcli("option", "patch", "update", "polylang", "force_lang", str(force_lang), "--format=json")
    wpcli("option", "patch", "update", "polylang", "hide_default", "true" if hide_default else "false", "--format=json")
    php('PLL()->model->clean_languages_cache(); delete_option("rewrite_rules");')
    wpcli("rewrite", "flush")
    php(CLEAR)


AR = "/ar/integ-pll-%D9%85%D9%86-%D9%86%D8%AD%D9%86".lower()
old = {k: wpcli("option", "get", k).strip() for k in ("show_on_front", "page_on_front", "page_for_posts", "posts_per_page", "blogdescription")}
try:
    set_env(no_cron=True)
    wpcli("plugin", "activate", "polylang")
    php(CLEANUP)
    # Set before it is translated, because Polylang rewrites the translations when the original changes.
    wpcli("option", "update", "blogdescription", "Site tagline")
    errors = php(LANGUAGES)
    check("the languages are added", errors == "", errors)
    ids = jphp(SETUP)
    wpcli("option", "update", "show_on_front", "page")
    wpcli("option", "update", "page_on_front", str(ids["home_en"]))
    wpcli("option", "update", "page_for_posts", str(ids["blog_en"]))
    wpcli("option", "update", "posts_per_page", "2")
    mode(1, True)

    print("--- pages")
    code, h, body, _ = get("/fr/integ-pll-a-propos.md")
    check("a translated page is served as Markdown", is_md(code, h) and "Corps de la page a propos" in body, (code, h.get("location"), body[:200]))
    check("its front matter has its own address and language", 'url: "%s/"' % url("/fr/integ-pll-a-propos") in body and 'language: "fr-FR"' in body, body[:300])
    code, h, body, _ = get(AR + ".md")
    check("the Arabic page too", is_md(code, h) and "نص صفحة من نحن" in body and 'language: "ar"' in body, (code, body[:300]))
    code, h, body, _ = get("/integ-pll-about.md")
    check("the English page stays at the root", is_md(code, h) and "English about body" in body and 'language: "en-US"' in body, (code, body[:300]))
    for path, text in (("/fr/index.md", "Corps de la page accueil"), ("/fr/index.html.md", "Corps de la page accueil"), ("/ar/index.md", "نص الصفحة الرئيسية"), ("/index.md", "English home body")):
        code, h, body, _ = get(path)
        check("%s is that language's home page" % path, is_md(code, h) and text in body, (code, h.get("location"), body[:200]))

    print("--- discovery tag")
    for path, md in (("/fr/integ-pll-accueil/", url("/fr/index.md")), (AR + "/", url(AR + ".md")), ("/", url("/index.md"))):
        code, h, html, _ = get(path)
        check("%s names its Markdown address" % path, 'type="text/markdown" href="%s"' % md in html, (code, tags(html)))

    print("--- no translation")
    for path in ("/fr/integ-pll-only-en.md", "/ar/integ-pll-only-en.md", "/integ-pll-seulement.md", "/fr/no-such-page.md"):
        code, h, body, _ = get(path, follow=False)
        check("%s is a 404, not another language" % path, plain_404(code, h), (code, h.get("location"), body[:200]))
    code, h, _, _ = get("/fr/integ-pll-about.md", follow=False)
    check("the English slug under /fr/ redirects to the French Markdown", code == 301 and h.get("location") == url("/fr/integ-pll-a-propos.md"), (code, h.get("location")))

    print("--- background generation")
    php(CLEAR)
    warm()
    for key, lang, text in (("about_fr", "fr-FR", "Corps de la page a propos"), ("home_ar", "ar", "نص الصفحة الرئيسية"), ("about_en", "en-US", "English about body")):
        r = row(ids[key])
        check("a background task generates %s in its language" % key, r is not None and r["source"] == "loopback" and text in r["markdown"] and 'language: "%s"' % lang in r["markdown"], r and r["markdown"][:300])
    addresses = jphp("$u = new AgentWelcome\\Http\\Urls(); echo json_encode( array( $u->markdown_url( get_post( %d ) ), $u->markdown_url( get_post( %d ) ), $u->view_count( get_post( %d ) ) ) );" % (ids["home_fr"], ids["home_ar"], ids["blog_fr"]))
    check("addresses and views are right outside their language", addresses == [url("/fr/index.md"), url("/ar/index.md"), 2], addresses)

    print("--- llms.txt")
    php('delete_transient("agentwelcome_out_llms");')
    code, h, llms, _ = get("/llms.txt", headers={"Accept-Language": "fr"})
    lines = llms.splitlines()
    fr_at = lines.index("## Français") if "## Français" in lines else -1
    ar_at = lines.index("## العربية") if "## العربية" in lines else -1
    first, french, arabic = lines[:fr_at], lines[fr_at:ar_at], lines[ar_at:]
    check("it has a part for each other language, after the default one", code == 200 and 0 < fr_at < ar_at, llms[:600])
    check("the default part lists English addresses only", any("(%s)" % url("/integ-pll-about.md") in l for l in first) and not any("/fr/" in l or "/ar/" in l for l in first), first)
    check("the French part has its tagline, home and pages", "> Slogan du site" in french and all(any("(%s)" % url(p) in l for l in french) for p in ("/fr/index.md", "/fr/integ-pll-a-propos.md", "/fr/integ-pll-journal.md")), french)
    check("the Arabic part lists the Arabic pages", any("(%s)" % url(AR + ".md") in l for l in arabic), arabic)
    links = re.findall(r"\]\((http[^)]+)\)", llms)
    check("every listed address is served", links and all(is_md(*site.get(l[len(B):])[:2]) for l in links), [l for l in links if not is_md(*site.get(l[len(B):])[:2])])
    code, h, _, _ = get("/fr/llms.txt", follow=False)
    check("/fr/llms.txt redirects to the one at the root", code == 301 and h.get("location") == B + "/llms.txt", (code, h.get("location")))

    print("--- paginated views")
    code, h, body, _ = get("/fr/integ-pll-journal/page/2.md")
    check("page/2.md is served per language", is_md(code, h) and "Article" in body and "Pll Post" not in body, (code, body[:400]))
    check("a view beyond the language's posts is a 404", plain_404(*get("/fr/integ-pll-journal/page/3.md", follow=False)[:2]))

    print("--- a change to a post")
    warm()
    php("wp_update_post( array( 'ID' => %d, 'post_content' => '<p>Texte modifié.</p>' ) );" % ids["post2_fr"])
    check("a French post marks the French blog page out of date, not the English one", row(ids["blog_fr"])["state"] == "stale" and row(ids["blog_en"])["state"] == "fresh", (row(ids["blog_fr"])["state"], row(ids["blog_en"])["state"]))

    print("--- exclusions")
    wpcli("option", "update", "agentwelcome_settings", json.dumps({"excluded_terms": [ids["term"]]}), "--format=json")
    check("excluding a term also leaves out the posts of its translations", plain_404(*get("/fr/integ-pll-article-1.md", follow=False)[:2]) and is_md(*get("/fr/integ-pll-article-2.md")[:2]))
    wpcli("option", "update", "agentwelcome_settings", '{"excluded_posts":"integ-pll-seulement","markdown_by_accept":true}', "--format=json")
    check("URL patterns ignore the language directory", plain_404(*get("/fr/integ-pll-seulement.md", follow=False)[:2]))
    code, h, body, _ = get("/fr/integ-pll-a-propos/", headers={"Accept": "text/markdown"})
    check("the Accept header works under a language", is_md(code, h) and "Corps de la page a propos" in body, (code, h.get("content-type")))
    wpcli("option", "delete", "agentwelcome_settings")

    print("--- debug headers")
    set_env(no_cron=True, debug=True)
    h = get("/fr/integ-pll-a-propos.md")[1]
    check("they say the language and post", h.get("x-agentwelcome-debug-language") == "fr" and h.get("x-agentwelcome-debug-post") == str(ids["about_fr"]), {k: v for k, v in h.items() if "debug" in k})
    set_env(no_cron=True)

    print("--- a directory for the default language too")
    mode(1, False)
    code, h, body, _ = get("/en/index.md")
    check("/en/index.md is the English home page", is_md(code, h) and "English home body" in body, (code, h.get("location"), body[:200]))
    code, h, body, _ = get("/index.md", headers={"Accept-Language": "fr"})
    check("/index.md stays English, whatever the browser asks for", is_md(code, h) and "English home body" in body, (code, body[:200]))
    warm()
    code, h, llms, _ = get("/llms.txt", follow=False)
    check("llms.txt stays at the root", code == 200 and "(%s)" % url("/en/index.md") in llms and "(%s)" % url("/fr/index.md") in llms, (code, h.get("location"), llms[:400]))
    code, h, _, _ = get("/fr/llms.txt", follow=False)
    check("and /fr/llms.txt redirects there", code == 301 and h.get("location") == B + "/llms.txt", (code, h.get("location")))

    print("--- language taken from the content")
    mode(0, True)
    warm()
    code, h, body, _ = get("/integ-pll-a-propos.md")
    check("front matter still has the page's language", is_md(code, h) and 'language: "fr-FR"' in body, (code, body[:300]))
    code, h, body, _ = get("/index.md")
    check("/index.md is the default language home page", is_md(code, h) and "English home body" in body, (code, body[:200]))
    html = get("/integ-pll-accueil/")[2]
    check("a translated home page names its own Markdown address", 'type="text/markdown" href="%s"' % url("/integ-pll-accueil.md") in html, tags(html))
    mode(1, True)

    print("--- without Polylang")
    wpcli("plugin", "deactivate", "polylang")
    wpcli("rewrite", "flush")
    php(CLEAR)
    check("a language directory means nothing", get("/fr/index.md", follow=False)[0] != 200)
    check("and llms.txt has no language parts", "## Français" not in get("/llms.txt")[2])
finally:
    wpcli("plugin", "activate", "polylang")
    php(CLEANUP)
    wpcli("plugin", "deactivate", "polylang")
    wpcli("option", "delete", "polylang")
    for k, v in old.items():
        wpcli("option", "update", k, v)
    wpcli("rewrite", "flush")
    wpcli("option", "delete", "agentwelcome_settings")
    php(CLEAR)
    clear_env()

done("polylang")
