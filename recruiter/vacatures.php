<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vacatures - TalentFlow</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="responsive.css">
    <link rel="shortcut icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 32 32%22><rect width=%2232%22 height=%2232%22 rx=%227%22 fill=%22%23234a34%22/><text x=%2216%22 y=%2222%22 font-size=%2218%22 text-anchor=%22middle%22>🍃</text></svg>" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <style>
        h1, h2, h3, h4 { font-family: 'Playfair Display', Georgia, serif; }
        body, p, a, li, span, label, b { font-family: 'DM Sans', sans-serif; }

        .vacature-lijst {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 20px;
            padding: 20px;
            max-width: 1100px;
            margin: 0 auto;
        }
        .section-vacature {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .vacature {
            background-color: #f8f9fa;
            border: 1px solid #ccc;
            border-radius: 8px;
            padding: 24px;
            box-shadow: 4px 4px 8px rgba(0,0,0,0.1);
            text-align: center;
            width: 100%;
            box-sizing: border-box;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .vacature:hover {
            transform: scale(1.02);
            box-shadow: 4px 4px 12px rgba(0,0,0,0.3);
        }
        .vacature h4 {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 1.5em;
            color: #333;
            margin-bottom: 10px;
        }
        .vacature p {
            font-family: 'DM Sans', sans-serif;
            font-size: 1.1em;
            color: #555;
            margin-bottom: 10px;
        }
        .vacature a {
            font-family: 'DM Sans', sans-serif;
            text-decoration: none;
            color: white;
            font-size: 1em;
            padding: 10px 15px;
            border-radius: 5px;
            background-color: #234a34;
            display: inline-block;
            margin-top: 10px;
            width: 80%;
        }
        .vacature a:hover { background-color: #1c3a29; }

        .intro-section {
            background-image: url(images/vacature.png);
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            width: 100%;
            height: 80vh;
            margin-top: 80px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            flex-direction: column;
            color: black;
            padding-left: 20px;
        }
        .intro-section a {
            text-decoration: none;
            color: white;
            font-family: 'DM Sans', sans-serif;
            font-size: 1.5rem;
            padding: 10px 20px;
            border-radius: 5px;
            background-color: #234a34;
            margin-top: 20px;
            width: auto;
        }
        .intro-section a:hover { background-color: #1c3a29; }
        .intro-section b {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 2.5rem;
            text-align: center;
            padding-left: 12px;
        }
        .text3-vac img {
            border-top: #234a34 10px solid;
            width: 50%;
            height: auto;
            margin-top: 20px;
            border-radius: 8px;
        }
        @media screen and (max-width: 768px) {
            .intro-section {
                height: 50vh;
                background-image: url(images/vacatureres.png);
                background-attachment: scroll;
            }
            .intro-section b { font-size: 1.2rem; padding-top: 120px; padding-left: 0; }
            .vacature a { width: 100%; }
            .text3-vac img { width: 100%; }
        }

        /* ── Open Sollicitatie knop ── */
        .open-sollicitatie-btn {
            display: inline-block;
            margin: 10px auto;
            padding: 14px 32px;
            background-color: #234a34;
            color: white;
            border-radius: 8px;
            font-family: 'DM Sans', sans-serif;
            font-weight: 700;
            font-size: 1.1rem;
            border: none;
            cursor: pointer;
            transition: background 0.2s, transform 0.15s;
            box-shadow: 0 4px 14px rgba(165,0,0,0.25);
        }
        .open-sollicitatie-btn:hover { background-color: #1c3a29; transform: scale(1.03); }
        .hrit-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,0.55); z-index: 99998;
            align-items: center; justify-content: center;
        }
        .hrit-overlay.show { display: flex; }
        .hrit-popup {
            background: #fff; border-radius: 16px; padding: 36px;
            max-width: 500px; width: 92%; position: relative;
            box-shadow: 0 8px 40px rgba(0,0,0,0.2);
            animation: popIn 0.3s ease;
        }
        @keyframes popIn { from{transform:scale(0.85);opacity:0;} to{transform:scale(1);opacity:1;} }
        .hrit-popup h3 {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 1.7rem; color: #234a34;
            margin-bottom: 12px; text-align: center;
        }
        .hrit-popup p {
            font-family: 'DM Sans', sans-serif; color: #555;
            margin-bottom: 20px; font-size: 1rem;
            line-height: 1.6; text-align: center;
        }
        .hrit-popup label {
            font-family: 'DM Sans', sans-serif; font-size: 0.9rem;
            font-weight: 600; color: #333; display: block; margin-bottom: 4px;
        }
        .hrit-popup input {
            width: 100%; padding: 10px 12px; border: 1px solid #ccc;
            border-radius: 6px; font-family: 'DM Sans', sans-serif;
            font-size: 0.95rem; margin-bottom: 14px; box-sizing: border-box;
        }
        .hrit-popup input[type="file"] { padding: 6px; }
        .hrit-btn-primary {
            width: 100%; padding: 13px; background: #234a34; color: white;
            border: none; border-radius: 8px; font-family: 'DM Sans', sans-serif;
            font-weight: 700; font-size: 1rem; cursor: pointer; transition: background 0.2s;
        }
        .hrit-btn-primary:hover { background: #1c3a29; }
        .hrit-btn-secondary {
            flex: 1; padding: 12px 20px; background: #f0f0f0; color: #555;
            border: none; border-radius: 8px; font-family: 'DM Sans', sans-serif;
            font-size: 1rem; cursor: pointer; transition: background 0.2s;
        }
        .hrit-btn-secondary:hover { background: #ddd; }
        .hrit-popup-btns { display: flex; gap: 12px; justify-content: center; }
        .hrit-close {
            position: absolute; top: 14px; right: 18px;
            font-size: 1.4rem; cursor: pointer; color: #aaa;
            background: none; border: none; line-height: 1;
        }
        .hrit-close:hover { color: #333; }
        .hrit-success { display:none; text-align:center; padding: 10px 0; }
        .hrit-success .check { font-size: 3rem; color: #1b9d60; }
    </style>
</head>
<body>

<?php
include 'config/database/connect.php';
include 'functies/header.php';
?>

<div class="intro-section">
    <b data-aos="fade-up"><strong>We zijn op zoek naar jou!</strong><br><a href="vacatures#vacatures">&#8595;</a></b>
</div>

<div class="text2-vac">
    <p>
        Ben jij klaar voor de volgende stap? Bij <strong>TalentFlow</strong> verbinden we getalenteerde mensen met bedrijven die écht het verschil maken in <strong>IT, Sales en Admin</strong>. We zoeken geen perfecte cv's, maar gedreven mensen met ambitie en de wil om te groeien.
    </p>
    <p>
        Of je nu net begint of al ervaring hebt, bij ons staat jouw ontwikkeling centraal. We begeleiden je van het eerste gesprek tot ver na je start met persoonlijke coaching, eerlijke feedback en een netwerk dat voor je openstaat.
        Wat je rol ook is, je krijgt bij ons:
        <ul>
            <li>&#10003; Persoonlijke begeleiding en jobcoaching</li>
            <li>&#10003; Uitdagende projecten bij toonaangevende bedrijven</li>
            <li>&#10003; Een informele werksfeer met professionele focus</li>
            <li>&#10003; Doorgroeimogelijkheden in jouw richting</li>
            <li>&#10003; Ruimte voor jouw idee&#235;n en initiatief</li>
        </ul>
        Klaar om te starten? Bekijk hieronder onze openstaande vacatures en solliciteer vandaag nog.
    </p>
</div>
<br>

<div class="section-vacature" id="vacatures">
    <?php
    $stmt = $pdo->query("SELECT v.id, v.name, c.name AS customer_name, v.city FROM vacancy v LEFT JOIN consultant_vacancy cv ON v.id = cv.vacancy_id LEFT JOIN customer c ON v.customer_id = c.id WHERE cv.vacancy_id IS NULL ORDER BY v.id DESC");
    $vacancies = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    <h2 style="padding: 0 20px; text-align:center;">Beschikbare vacatures</h2>
    <p style="padding: 0 20px; color:#555; text-align:center;">Scroll om meerdere vacatures te zien.</p>
    <br>
    <div class="vacature-lijst">
        <?php if (empty($vacancies)): ?>
            <p>Geen vacatures beschikbaar.</p>
        <?php else: ?>
            <?php foreach ($vacancies as $vac): ?>
                <div class="vacature" data-aos="fade-up">
                    <h4>Vacature</h4>
                    <hr>
                    <p><strong>Functie: <?= htmlspecialchars($vac['name']) ?></strong></p>
                    <p>Locatie: <?= htmlspecialchars($vac['city']) ?></p>
                    <a href="vacature-omschrijving?id=<?= $vac['id'] ?>">Bekijk volledige omschrijving</a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>


<div style="text-align:center; padding: 10px 20px 40px;">
    <p style="font-family:'DM Sans',sans-serif; color:#555; margin-bottom:12px; font-size:1rem;">Geen vacature die bij je past?</p>
    <button class="open-sollicitatie-btn" onclick="openSolModal()">&#9993; Stuur een open sollicitatie</button>
</div>
<div class="text3-vac">
    <h1 data-aos="fade-up" id="waarom-soliciteren">Waarom solliciteren bij TalentFlow?</h1>
    <p data-aos="fade-up">Bij <strong>TalentFlow</strong> ben je meer dan een kandidaat je bent een partner. We begeleiden je persoonlijk, van het eerste gesprek tot na je start. Eerlijk, transparant en altijd met jouw groei als doel.</p>
    <p data-aos="fade-up">We geloven dat de juiste match verder gaat dan een cv. Daarom nemen we de tijd om jou echt te leren kennen je ambities, je sterktes en de richting waarin jij wil groeien. Zo brengen we je in contact met bedrijven die écht bij jou passen.</p>
    <p data-aos="fade-up">Vragen of wil je eerst kennismaken? Stuur een mailtje naar <strong><a href="mailto:info@hrit.be">info@hrit.be</a></strong> we antwoorden binnen de dag.</p>
    <a href="over-hrit" data-aos="fade-up" style="display:inline-block; margin-top:1rem; margin-bottom:2rem; padding:12px 28px; background-color:#234a34; color:white; text-decoration:none; border-radius:6px; font-family:'DM Sans',sans-serif; font-weight:600;">Meer over TalentFlow &rarr;</a>
    <img src="images/hire.png" alt="TalentFlow" width="100%" data-aos="fade-up">
</div>

<br><br><br><br><br>

<?php include 'functies/footer.php'; ?>

<script>
    AOS.init({ once: true, duration: 800, easing: 'ease-out', offset: 80 });
</script>
<script src="script.js"></script>

<!-- Exit Intent Popup -->
<div class="hrit-overlay" id="exit-overlay">
    <div class="hrit-popup">
        <button class="hrit-close" onclick="closeExit()">&#x2715;</button>
        <h3>Nog niet gevonden wat je zoekt?</h3>
        <p>Stuur een open sollicitatie en wij verbinden jou met de juiste bedrijven!</p>
        <div class="hrit-popup-btns">
            <button class="hrit-btn-primary" style="flex:1" onclick="closeExit(false);openSolModal();">&#9993; Open sollicitatie</button>
            <button class="hrit-btn-secondary" onclick="closeExit(true)">Verder kijken</button>
        </div>
    </div>
</div>

<!-- Open Sollicitatie Modal -->
<div class="hrit-overlay" id="sol-overlay">
    <div class="hrit-popup">
        <button class="hrit-close" onclick="closeSol()">&#x2715;</button>
        <h3>Open Sollicitatie</h3>
        <div class="hrit-success" id="sol-success">
            <div class="check">&#10003;</div>
            <p><strong>Bedankt!</strong><br>Je open sollicitatie is ingediend. We nemen snel contact op!</p>
        </div>
        <form id="sol-form" enctype="multipart/form-data">
            <label>Voornaam *</label>
            <input type="text" name="voornaam" required>
            <label>Achternaam *</label>
            <input type="text" name="achternaam" required>
            <label>E-mail *</label>
            <input type="email" name="email" required>
            <label>CV (PDF of Word) *</label>
            <input type="file" name="directory" accept=".pdf,.doc,.docx" required>
            <button type="submit" class="hrit-btn-primary">Verstuur &rarr;</button>
        </form>
    </div>
</div>

<script>
(function(){
    var exitShown = false;

    function showExit(){
        if (exitShown || sessionStorage.getItem('talentflow_exit_ok')) return;
        exitShown = true;
        document.getElementById('exit-overlay').classList.add('show');
    }

    if (!sessionStorage.getItem('talentflow_exit_ok')) {
        // 1. Muis verlaat browser bovenaan
        document.addEventListener('mouseleave', function(e){
            if (e.clientY <= 5) showExit();
        });

        // 2. Na 40 seconden inactiviteit (mobiel)
        setTimeout(showExit, 40000);

        // 3. Bij navigeren naar andere pagina (link klik)
        document.addEventListener('click', function(e){
            var link = e.target.closest('a');
            if (!link) return;
            var href = link.getAttribute('href');
            if (!href || href.startsWith('#') || href.startsWith('mailto') || href.startsWith('tel')) return;
            if (link.target === '_blank') return;
            if (exitShown || sessionStorage.getItem('talentflow_exit_ok')) return;

            e.preventDefault();
            showExit();

            // Bewaar bestemming zodat "Verder kijken" er naartoe gaat
            document.getElementById('exit-overlay').dataset.dest = href;
        });


    }
    window.closeExit = function(goToDest){
        var overlay = document.getElementById('exit-overlay');
        overlay.classList.remove('show');
        sessionStorage.setItem('talentflow_exit_ok','1');
        if (goToDest && overlay.dataset.dest) {
            window.location.href = overlay.dataset.dest;
        }
    };
    window.openSolModal = function(){
        document.getElementById('sol-overlay').classList.add('show');
        document.body.style.overflow='hidden';
    };
    window.closeSol = function(){
        document.getElementById('sol-overlay').classList.remove('show');
        document.body.style.overflow='';
    };
    document.getElementById('exit-overlay').addEventListener('click', function(e){ if(e.target===this) closeExit(true); });
    document.getElementById('sol-overlay').addEventListener('click', function(e){ if(e.target===this) closeSol(); });
    document.getElementById('sol-form').addEventListener('submit', function(e){
        e.preventDefault();
        var fd = new FormData(this);
        fetch('open-sollicitatie.php', { method:'POST', body:fd })
        .then(function(r){ return r.json(); })
        .then(function(d){
            if(d.success){
                document.getElementById('sol-form').style.display='none';
                document.getElementById('sol-success').style.display='block';
                hritConfetti();
                setTimeout(closeSol, 3500);
            } else {
                alert('Fout: ' + (d.error || 'Onbekende fout'));
            }
        })
        .catch(function(err){
            console.error('Fetch fout:', err);
            alert('Verbindingsfout: ' + err.message);
        });
    });
})();
</script>

<script>
function hritConfetti(){
    var colors=['#234a34','#8b5e3c','#ffffff','#ffcc00','#ff8800','#2c5238','#ffdd00'];
    var canvas=document.createElement('canvas');
    canvas.style.cssText='position:fixed;top:0;left:0;width:100vw;height:100vh;z-index:2147483647;pointer-events:none;';
    document.body.appendChild(canvas);
    var ctx=canvas.getContext('2d');
    canvas.width=window.innerWidth; canvas.height=window.innerHeight;
    var pieces=[];
    for(var i=0;i<160;i++){
        pieces.push({
            x:Math.random()*canvas.width,
            y:Math.random()*canvas.height-canvas.height,
            w:Math.random()*14+5, h:Math.random()*7+3,
            c:colors[Math.floor(Math.random()*colors.length)],
            rot:Math.random()*360,
            vx:Math.random()*3-1.5, vy:Math.random()*5+2, vr:Math.random()*8-4,
            op:1
        });
    }
    var start=null, dur=4000;
    function frame(ts){
        if(!start) start=ts;
        var e=ts-start;
        ctx.clearRect(0,0,canvas.width,canvas.height);
        var alive=false;
        pieces.forEach(function(p){
            p.x+=p.vx; p.y+=p.vy; p.rot+=p.vr;
            if(e>dur*0.65) p.op-=0.018;
            p.op=Math.max(0,p.op);
            if(p.op>0) alive=true;
            ctx.save();
            ctx.globalAlpha=p.op;
            ctx.translate(p.x+p.w/2, p.y+p.h/2);
            ctx.rotate(p.rot*Math.PI/180);
            ctx.fillStyle=p.c;
            ctx.beginPath();
            ctx.ellipse(0,0,p.w/2,p.h/2,0,0,Math.PI*2);
            ctx.fill();
            ctx.restore();
        });
        if(alive && e<dur*1.5) requestAnimationFrame(frame);
        else canvas.remove();
    }
    requestAnimationFrame(frame);
}
</script>
</body>
</html>