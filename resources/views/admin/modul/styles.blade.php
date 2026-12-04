@once
@push('css')
<style>
    .module-picker-fab {
        position: fixed; top: 76px; right: 0; z-index: 1035;
        display: inline-flex; align-items: center; justify-content: center;
        width: 46px; height: 46px; padding: 0; border: 0; border-radius: 12px 0 0 12px;
        background: var(--brand-primary, #0e78a8); color: #fff; font-size: 22px;
        box-shadow: 0 4px 16px rgba(8,62,89,.25); cursor: pointer;
        transition: background .2s ease, width .2s ease;
    }
    .module-picker-fab:hover { width: 52px; background: var(--brand-primary-dark, #095b80); }
    .module-picker-fab:focus-visible { outline: 3px solid #ffbf3f; outline-offset: 3px; }
    body.module-picker-open .module-picker-fab { z-index: 1070; }
    .module-picker-container { overflow-x: hidden !important; }
    .module-picker-enter { animation: module-picker-slide-in .3s ease-out both; }
    .module-picker-leave { animation: module-picker-slide-out .22s ease-in both; }
    @keyframes module-picker-slide-in {
        from { opacity: 0; transform: translateX(100%); }
        to { opacity: 1; transform: translateX(0); }
    }
    @keyframes module-picker-slide-out {
        from { opacity: 1; transform: translateX(0); }
        to { opacity: 0; transform: translateX(100%); }
    }
    @media (prefers-reduced-motion: reduce) {
        .module-picker-enter, .module-picker-leave { animation-duration: .01ms; }
    }
    @media (prefers-reduced-motion: reduce) { .module-picker-fab { transition: none; } }
    .module-picker-popup { max-width: calc(100vw - 24px) !important; border-radius: 20px !important; }
    .module-picker-popup .module-picker-body { margin: 16px 0 0; padding: 0; max-height: 75vh; overflow-y: auto; }
    .module-picker-popup .module-home__grid { margin: 0 auto; }
    .module-home {
        min-height: calc(100vh - 57px);
        padding: clamp(24px, 3vw, 40px);
        background: radial-gradient(ellipse at 95% 0%, #e3f5ee 0%, transparent 45%),
                    radial-gradient(ellipse at 0% 100%, #ede8fb 0%, transparent 45%), #f8fafc !important;
    }
    .module-home__inner { max-width: 1100px; margin: 0 auto; }
    .module-home--full { min-height: 100vh; margin-left: 0 !important; }
    .module-home--full .module-home__eyebrow,
    .module-home--full h1,
    .module-home--full .module-home__intro { text-align: center; }
    .module-home__logo { display: flex; justify-content: center; margin: 8px 0 30px; }
    .module-home__logo img { max-width: 200px; height: 90px; object-fit: contain; }
    .module-home__eyebrow { color: #558477; font-size: 12px; font-weight: 700; letter-spacing: .18em; text-transform: uppercase; margin-bottom: 14px; }
    .module-home h1 { color: #233b46; font-size: clamp(24px, 2.5vw, 30px); font-weight: 700; letter-spacing: -.035em; margin-bottom: 10px; }
    .module-home__intro { color: #74818c; font-size: 14px; margin-bottom: 26px; }
    .module-home__grid { display: flex; flex-wrap: wrap; justify-content: center; gap: 14px; width: 762px; max-width: 100%; margin: 0 auto; padding: 10px 0 24px; }
    .module-home__grid > .module-home__card { flex: 0 0 180px; }
    .module-home__card {
        --module-color: #318b76; --module-soft: #e4f5ee;
        position: relative; display: flex; flex-direction: column;
        align-items: flex-start; text-align: left; width: 100%; min-height: 164px;
        padding: 18px; border: 1px solid #fff; border-radius: 16px;
        background: rgba(255,255,255,.94); color: #233b46;
        box-shadow: 0 8px 30px rgba(40, 62, 80, .045); cursor: pointer;
        transition: transform .22s ease, box-shadow .22s ease, border-color .22s ease;
        font-family: inherit;
    }
    .module-home__card:hover, .module-home__card:focus-visible {
        transform: translateY(-5px); border-color: var(--module-color);
        box-shadow: 0 18px 38px rgba(40,62,80,.12); outline: none;
    }
    .module-home__icon {
        display: inline-flex; align-items: center; justify-content: center;
        width: 44px; height: 44px; border-radius: 13px;
        background: var(--module-soft); color: var(--module-color); font-size: 20px;
        margin-bottom: 16px; transition: transform .22s ease;
    }
    .module-home__card:hover .module-home__icon { transform: rotate(-6deg) scale(1.06); }
    .module-home__name { font-size: 17px; font-weight: 700; margin-bottom: 5px; }
    .module-home__description { color: #7b8792; font-size: 12px; line-height: 1.5; }
    .module-home__accent { position: absolute; right: 18px; top: 22px; width: 6px; height: 6px; border-radius: 50%; background: var(--module-color); opacity: .5; }
    body.dark-mode .module-home { background: #192530 !important; }
    body.dark-mode .module-home h1 { color: #eef4fa; }
    body.dark-mode .module-home__card { background: #263643; color: #eef4fa; border-color: #354956; }
    body.dark-mode .module-home__description, body.dark-mode .module-home__intro { color: #b7c6d1; }
    @media (max-width: 575px) {
        .module-home { padding: 24px 18px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .module-home__card, .module-home__icon { transition: none; }
        .module-home__card:hover, .module-home__card:focus-visible,
        .module-home__card:hover .module-home__icon { transform: none; }
    }
</style>
@endpush
@endonce
