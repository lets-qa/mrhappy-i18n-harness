<?php
// --- Config ---
$SUPPORTED = ['en','es','ja','de','fr'];
$COOKIE_NAME = 'lang';
$COOKIE_TTL_DAYS = 365;

// Custom locale map: override specific locales to a supported language.
// Keys and values should be lower-case. Examples shown; expand as needed.
$LOCALE_MAP = [
    'en-us' => 'en',
    'en-gb' => 'en',
    'es-mx' => 'es',
    'es-419' => 'es',
    'fr-ca' => 'fr',
    'de-at' => 'de',
    'ja-jp' => 'ja',
];

// --- Infer language ---

function parse_accept_language($header) {
    // Returns array of locale codes ordered by descending quality (q)
    // Example header: "fr-CA,fr;q=0.8,en-US;q=0.6,en;q=0.4"
    $out = [];
    foreach (explode(',', $header) as $part) {
        $bits = explode(';', trim($part));
        $locale = strtolower(trim($bits[0]));
        $q = 1.0;
        if (isset($bits[1]) && str_starts_with(trim($bits[1]), 'q=')) {
            $q = (float)substr(trim($bits[1]), 2);
        }
        $out[] = ['locale' => $locale, 'q' => $q];
    }
    // sort desc by q
    usort($out, function($a,$b){ return $b['q'] <=> $a['q']; });
    return array_map(fn($e) => $e['locale'], $out);
}

function resolve_locale_to_lang($locale, $supported, $localeMap) {
    $l = strtolower($locale);
    if (isset($localeMap[$l]) && in_array($localeMap[$l], $supported, true)) {
        return $localeMap[$l];
    }
    // exact match if locale is a simple code and supported
    if (in_array($l, $supported, true)) return $l;
    // try base language (e.g., fr-ca -> fr)
    $dash = strpos($l, '-');
    if ($dash !== false) {
        $base = substr($l, 0, $dash);
        if (in_array($base, $supported, true)) return $base;
    }
    return null;
}

function pick_lang($supported, $cookieName) {
    global $LOCALE_MAP;
    // 1) explicit ?lang=
    if (isset($_GET['lang']) && in_array($_GET['lang'], $supported, true)) {
        return $_GET['lang'];
    }
    // 2) explicit ?locale= (custom override)
    if (isset($_GET['locale'])) {
        $resolved = resolve_locale_to_lang($_GET['locale'], $supported, $LOCALE_MAP);
        if ($resolved) return $resolved;
    }
    // 3) cookie
    if (!empty($_COOKIE[$cookieName]) && in_array($_COOKIE[$cookieName], $supported, true)) {
        return $_COOKIE[$cookieName];
    }
    // 4) Accept-Language, with q-values + base fallback + custom map
    if (!empty($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
        foreach (parse_accept_language($_SERVER['HTTP_ACCEPT_LANGUAGE']) as $loc) {
            $resolved = resolve_locale_to_lang($loc, $supported, $LOCALE_MAP);
            if ($resolved) return $resolved;
        }
    }
    // 5) default
    return 'en';
}

$lang = pick_lang($SUPPORTED, $COOKIE_NAME);

// Persist cookie if new
if (!isset($_COOKIE[$COOKIE_NAME]) || $_COOKIE[$COOKIE_NAME] !== $lang) {
    setcookie($COOKIE_NAME, $lang, [
        'expires' => time() + 60*60*24*$COOKIE_TTL_DAYS,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']),
        'httponly' => false,
        'samesite' => 'Lax'
    ]);
}

// Load translations
require __DIR__ . "/i18n/$lang.php"; // returns $T (array)
function t($key) {
    global $T;
    return $T[$key] ?? $key;
}
?>
<!doctype html>
<html lang="<?=htmlspecialchars($lang)?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=t('app.title')?></title>
<style>
  :root { --fg:#0b1220; --muted:#5a6575; --blue:#2a66f0; --bg:#f7f8fa; --card:#fff; }
  * { box-sizing: border-box; }
  body { margin:0; font-family: system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif; background: var(--bg); color:var(--fg)}
  .wrap { max-width: 980px; margin: 3rem auto; padding: 0 1rem; }
  header { display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem; }
  .lang { display:flex; gap:.5rem; align-items:center; }
  select { padding:.5rem .6rem; }
  .tabs { display:flex; gap: .25rem; margin: 1rem 0; }
  .tab { padding:.75rem 1rem; border:1px solid #ddd; background:#eee; cursor:pointer; }
  .tab[aria-selected="true"] { background:var(--card); border-bottom-color: var(--card); }
  .card { background:var(--card); border:1px solid #ddd; border-radius:.5rem; padding:1.25rem; }
  form { display:grid; gap:.75rem; }
  label { font-weight:600; }
  input[type="text"], input[type="password"], input[type="email"] {
    width:100%; padding:.65rem .75rem; border:1px solid #cfd6e4; border-radius:.4rem;
  }
  .btn-primary { background:var(--blue); color:#fff; border:none; padding:.75rem 1rem; border-radius:.4rem; cursor:pointer; }
  .subtle { color:var(--muted); font-size:.9rem; }
  footer { margin-top:2rem; color:var(--muted); font-size:.9rem; text-align:center; }
  .grid { display:grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; align-items:start; }
  @media (max-width: 860px){ .grid { grid-template-columns: 1fr; } }
  .hero { background:#eaf0ff; border:1px dashed #b9c9ff; border-radius:.5rem; padding:1rem; }
</style>
</head>
<body>
  <div class="wrap">
    <header>
      <h1><?=t('brand.heading')?></h1>
      <div class="lang">
        <label for="langSel"><?=t('lang.label')?></label>
        <select id="langSel" aria-label="<?=t('lang.label')?>">
          <?php foreach ($SUPPORTED as $code): ?>
            <option value="<?=$code?>" <?=$code===$lang?'selected':''?>><?=t("lang.name.$code")?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </header>

    <div class="grid">
      <section>
        <nav role="tablist" aria-label="<?=t('tabs.aria')?>" class="tabs">
          <button class="tab" role="tab" id="tab-login" aria-selected="true" aria-controls="panel-login"><?=t('tabs.login')?></button>
          <button class="tab" role="tab" id="tab-register" aria-selected="false" aria-controls="panel-register"><?=t('tabs.register')?></button>
        </nav>

        <div class="card" id="panel-login" role="tabpanel" aria-labelledby="tab-login">
          <form autocomplete="on" novalidate>
            <div>
              <label for="login-username"><?=t('fields.username.label')?></label>
              <input id="login-username" type="text" placeholder="<?=t('fields.username.placeholder_login')?>" required>
            </div>
            <div>
              <label for="login-password"><?=t('fields.password.label')?></label>
              <input id="login-password" type="password" placeholder="<?=t('fields.password.placeholder_login')?>" required>
            </div>
            <button class="btn-primary" type="submit"><?=t('actions.login')?></button>
          </form>
          <p class="subtle" style="margin-top:.75rem"><?=t('legal.disclaimer')?></p>
        </div>

        <div class="card" id="panel-register" role="tabpanel" aria-labelledby="tab-register" hidden>
          <form autocomplete="on" novalidate>
            <div>
              <label for="reg-username"><?=t('fields.username.label')?></label>
              <input id="reg-username" type="text" placeholder="<?=t('fields.username.placeholder_register')?>" required>
            </div>
            <div>
              <label for="reg-password"><?=t('fields.password.label')?></label>
              <input id="reg-password" type="password" placeholder="<?=t('fields.password.placeholder_register')?>" required>
            </div>
            <div>
              <label for="reg-confirm"><?=t('fields.confirm.label')?></label>
              <input id="reg-confirm" type="password" placeholder="<?=t('fields.confirm.placeholder')?>" required>
            </div>
            <div>
              <label for="reg-email"><?=t('fields.email.label')?></label>
              <input id="reg-email" type="email" placeholder="<?=t('fields.email.placeholder')?>" required>
            </div>
            <div class="grid" style="grid-template-columns:1fr 1fr; gap:.75rem">
              <div>
                <label for="reg-first"><?=t('fields.first.label')?></label>
                <input id="reg-first" type="text" placeholder="<?=t('fields.first.placeholder')?>">
              </div>
              <div>
                <label for="reg-last"><?=t('fields.last.label')?></label>
                <input id="reg-last" type="text" placeholder="<?=t('fields.last.placeholder')?>">
              </div>
            </div>
            <button class="btn-primary" type="submit"><?=t('actions.register')?></button>
          </form>
          <p class="subtle" style="margin-top:.75rem"><?=t('legal.disclaimer')?></p>
        </div>
      </section>

      <aside class="hero">
        <h2><?=t('hero.title')?></h2>
        <p><?=t('hero.blurb')?></p>
        <p class="subtle">© 2024 MrHappy.app · <a href="#"><?=t('legal.privacy')?></a> | <a href="#"><?=t('legal.terms')?></a></p>
      </aside>
    </div>

    <footer>
      <div><?=t('support.cta')?> · <a href="#"><?=t('support.link')?></a></div>
    </footer>
  </div>

<script>
  // Language selector (client-side swap + cookie write + server reload)
  const COOKIE_TTL_DAYS = <?=$COOKIE_TTL_DAYS?>;
  const langSel = document.getElementById('langSel');
  langSel.addEventListener('change', (e) => {
    const lang = e.target.value;
    document.cookie = "<?=$COOKIE_NAME?>=" + lang + "; Max-Age=" + (60*60*24*COOKIE_TTL_DAYS) + "; Path=/; SameSite=Lax";
    const url = new URL(window.location.href);
    url.searchParams.set('lang', lang);
    window.location.href = url.toString();
  });

  // Tabs
  const tabLogin = document.getElementById('tab-login');
  const tabRegister = document.getElementById('tab-register');
  const panelLogin = document.getElementById('panel-login');
  const panelRegister = document.getElementById('panel-register');

  function activate(which) {
    const isLogin = which === 'login';
    tabLogin.setAttribute('aria-selected', isLogin ? 'true' : 'false');
    tabRegister.setAttribute('aria-selected', !isLogin ? 'true' : 'false');
    panelLogin.hidden = !isLogin;
    panelRegister.hidden = isLogin;
    history.replaceState({}, '', '#'+which);
  }
  tabLogin.addEventListener('click', () => activate('login'));
  tabRegister.addEventListener('click', () => activate('register'));
  if (location.hash === '#register') activate('register');
</script>
</body>
</html>
