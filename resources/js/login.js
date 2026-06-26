/* ════ WAVE CANVAS ════ */
(function(){
    const cv  = document.getElementById('bg');
    if (!cv) return; // Guard clause jika elemen tidak ditemukan
    
    const ctx = cv.getContext('2d');
    let W, H, frame = 0;

    const WAVES = [
        { y: 0.68, amp: 0.10, freq: 1.3, spd: 0.38, ph: 0.0, r:21,  g:101, b:192, a: 0.60 },
        { y: 0.72, amp: 0.08, freq: 1.7, spd: 0.52, ph: 1.1, r:13,  g:71,  b:161, a: 0.45 },
        { y: 0.76, amp: 0.07, freq: 2.1, spd: 0.66, ph: 2.3, r:66,  g:165, b:245, a: 0.30 },
        { y: 0.80, amp: 0.06, freq: 2.5, spd: 0.80, ph: 0.7, r:0,   g:180, b:216, a: 0.22 },
        { y: 0.62, amp: 0.06, freq: 1.0, spd: 0.28, ph: 3.0, r:25,  g:118, b:210, a: 0.18 },
        { y: 0.84, amp: 0.05, freq: 3.0, spd: 0.95, ph: 1.8, r:100, g:180, b:255, a: 0.14 },
    ];

    function resize(){
        W = cv.width  = window.innerWidth;
        H = cv.height = window.innerHeight;
    }
    resize();
    window.addEventListener('resize', resize);

    function draw(){
        frame++;
        const t = frame * 0.012;

        ctx.clearRect(0, 0, W, H);

        /* Base gradient */
        const bg = ctx.createLinearGradient(0,0,0,H);
        bg.addColorStop(0,   '#030c1c');
        bg.addColorStop(0.5, '#050f22');
        bg.addColorStop(1,   '#030a18');
        ctx.fillStyle = bg;
        ctx.fillRect(0,0,W,H);

        /* Left ambient blob */
        const blob = ctx.createRadialGradient(W*0.12, H*0.52, 0, W*0.12, H*0.52, W*0.65);
        blob.addColorStop(0,   'rgba(21,101,192,0.30)');
        blob.addColorStop(0.45,'rgba(13,55,160,0.12)');
        blob.addColorStop(1,   'transparent');
        ctx.fillStyle = blob;
        ctx.fillRect(0,0,W,H);

        /* Centre-top shimmer */
        const sh = ctx.createRadialGradient(W*0.5, H*0.08, 0, W*0.5, H*0.08, W*0.38);
        sh.addColorStop(0, 'rgba(66,165,245,0.10)');
        sh.addColorStop(1, 'transparent');
        ctx.fillStyle = sh;
        ctx.fillRect(0,0,W,H);

        /* Waves */
        for(const w of WAVES){
            ctx.beginPath();
            ctx.moveTo(0, H);

            for(let x = 0; x <= W; x++){
                const nx = x / W;
                const y = w.y * H
                    + Math.sin(nx * Math.PI * 2 * w.freq + t * w.spd + w.ph) * w.amp * H
                    + Math.sin(nx * Math.PI * 2 * w.freq * 0.6 + t * w.spd * 1.3 + w.ph * 1.7) * w.amp * H * 0.4;
                ctx.lineTo(x, y);
            }

            ctx.lineTo(W, H);
            ctx.closePath();

            const wg = ctx.createLinearGradient(0, (w.y - w.amp) * H, 0, H);
            wg.addColorStop(0,   `rgba(${w.r},${w.g},${w.b},${w.a})`);
            wg.addColorStop(0.6, `rgba(${w.r},${w.g},${w.b},${(w.a*0.4).toFixed(2)})`);
            wg.addColorStop(1,   `rgba(${w.r},${w.g},${w.b},0.03)`);
            ctx.fillStyle = wg;
            ctx.fill();
        }

        /* Vignette */
        const vig = ctx.createRadialGradient(W/2,H/2,H*0.05, W/2,H/2,H*0.9);
        vig.addColorStop(0,'transparent');
        vig.addColorStop(1,'rgba(1,5,16,0.72)');
        ctx.fillStyle = vig;
        ctx.fillRect(0,0,W,H);

        requestAnimationFrame(draw);
    }

    draw();
})();

/* ════ FLOATING PARTICLES ════ */
(function(){
    const wrap = document.getElementById('particles');
    if (!wrap) return;

    const N = 30;
    for(let i = 0; i < N; i++){
        const el  = document.createElement('div');
        el.className = 'p';
        const sz  = Math.random() * 3 + 1;
        Object.assign(el.style, {
            width:              sz + 'px',
            height:             sz + 'px',
            left:               (Math.random() * 100) + '%',
            animationDelay:     (Math.random() * 20) + 's',
            animationDuration:  (13 + Math.random() * 16) + 's',
        });
        wrap.appendChild(el);
    }
})();