<?php
session_start();

if (isset($_GET['lang'])) {
    $_SESSION['lang'] = $_GET['lang'];
}

$lang = $_SESSION['lang'] ?? 'nl';
?>

<style>
.navbar {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px 40px;
    background: #fff;
    min-height: 90px;
    z-index: 999;
}

.navbar .logo {
    position: absolute;
    left: 40px;
    top: 50%;
    transform: translateY(-50%);
}

.navbar .logo img {
    height: 60px;
    width: auto;
    display: block;
}

.menu {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 35px;
    list-style: none;
    margin: 0;
    padding: 0;
}

.menu li {
    position: relative;
}

.menu li a {
    text-decoration: none;
    color: #222;
    font-weight: 600;
    font-size: 16px;
}

.submenu {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    min-width: 200px;
    background: #fff;
    list-style: none;
    margin: 0;
    padding: 10px 0;
    box-shadow: 0 8px 20px rgba(0,0,0,0.12);
    z-index: 9999;
}

.submenu li {
    padding: 0;
}

.submenu li a {
    display: block;
    padding: 10px 15px;
    white-space: nowrap;
}

.dropdown:hover .submenu {
    display: block;
}

/* KNOP GEGARANDEERD RECHTS */
.lang-switch {
    position: absolute;
    right: 40px;
    top: 50%;
    transform: translateY(-50%);
    z-index: 10000;
}

.lang-switch a {
    display: inline-block;
    padding: 8px 16px;
    background: #f2f2f2;
    border: 1px solid #ccc;
    border-radius: 20px;
    text-decoration: none;
    color: #111;
    font-weight: 700;
    font-size: 14px;
    line-height: 1;
}

.lang-switch a:hover {
    background: #e8e8e8;
}

/* HAMBURGER UIT, TENZIJ JE DIE LATER NODIG HEBT */
.hamburger {
    display: none;
}
</style>

<nav class="navbar">
    <a href="home" class="logo">
        <span class="inline-flex items-center gap-2"><span style="display:inline-flex;height:34px;width:34px;align-items:center;justify-content:center;border-radius:9px;background:#8b5e3c;color:#fff;font-size:18px;">🍃</span><span style="font-weight:800;font-size:22px;color:#234a34;line-height:1;">Talent<span style="color:#8b5e3c;">Flow</span></span></span>
    </a>

    <ul class="menu">
        <li><a href="home">Home</a></li>

        <li class="dropdown">
            <a href="over-hrit">Over Ons</a>
            <ul class="submenu">
                <li><a href="over-hrit#missie">Missie &amp; Visie</a></li>
                <li><a href="over-hrit#hrit">Waarom TalentFlow</a></li>
            </ul>
        </li>

        <li class="dropdown">
            <a href="bedrijven">Bedrijven</a>
            <ul class="submenu">
                <li><a href="bedrijven#tryandhire">Try and Hire</a></li>
                <li><a href="bedrijven#consultancy">Consultancy</a></li>
                <li><a href="bedrijven#werving">Aanwerving</a></li>
            </ul>
        </li>

        <li><a href="talent">Talent</a></li>
        <li><a href="vacatures">Vacatures</a></li>
        <li><a href="talent#review">Reviews</a></li>
        <li><a href="contact">Contact</a></li>
    </ul>

    <div class="lang-switch">
        <a href="?lang=<?php echo ($lang === 'nl' ? 'en' : 'nl'); ?>">
            <?php echo ($lang === 'nl' ? 'EN' : 'NL'); ?>
        </a>
    </div>
</nav>