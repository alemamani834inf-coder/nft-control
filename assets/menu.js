(function () {
    const side = document.getElementById('side'), velo = document.getElementById('velo'), btn = document.getElementById('btnMenu');
    if (!side || !btn) return;
    function alternar(abrir) {
        side.classList.toggle('abierto', abrir);
        velo.classList.toggle('visible', abrir);
        btn.setAttribute('aria-expanded', abrir);
    }
    btn.addEventListener('click', () => alternar(!side.classList.contains('abierto')));
    velo.addEventListener('click', () => alternar(false));
    document.addEventListener('keydown', e => { if (e.key === 'Escape') alternar(false); });
})();