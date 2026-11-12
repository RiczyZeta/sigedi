@once
<style>
    /* SIGEDI · Sprint 6 — estilos acotados a .s6 para no alterar el resto del sistema */
    .s6 {
        color-scheme: light;
        --s6-verde: #1d7a46;
        --s6-verde-osc: #0f4d2c;
        --s6-tinta: #1d2320;
        --s6-tinta-2: #52514e;
        --s6-tenue: #6b706c;
        --s6-borde: #e3e8e5;
        --s6-fondo: #f6f8f7;
        --s6-grid: #e1e0d9;
        --s6-base: #c3c2b7;
        color: var(--s6-tinta);
    }
    .s6 .s6-encabezado { display: flex; flex-wrap: wrap; gap: .75rem; align-items: flex-end; justify-content: space-between; margin-bottom: 1rem; }
    .s6 .s6-titulo { font-size: 1.4rem; font-weight: 700; margin: 0; }
    .s6 .s6-sub { color: var(--s6-tenue); font-size: .85rem; margin: .2rem 0 0; }
    .s6 .s6-card { background: #fff; border: 1px solid var(--s6-borde); border-radius: 12px; box-shadow: 0 1px 2px rgba(16, 24, 20, .04); padding: 1rem 1.1rem; height: 100%; }
    .s6 .s6-card-titulo { font-size: .95rem; font-weight: 700; margin: 0 0 .15rem; }
    .s6 .s6-card-sub { font-size: .78rem; color: var(--s6-tenue); margin: 0 0 .85rem; }
    .s6 .s6-filtros { background: #fff; border: 1px solid var(--s6-borde); border-radius: 12px; padding: .85rem 1rem; margin-bottom: 1rem; }
    .s6 .s6-filtros .form-label { font-size: .75rem; color: var(--s6-tinta-2); margin-bottom: .25rem; }
    .s6 .s6-kpi-label { font-size: .78rem; color: var(--s6-tinta-2); margin-bottom: .3rem; }
    .s6 .s6-kpi-valor { font-size: 1.75rem; font-weight: 600; line-height: 1.1; }
    .s6 .s6-kpi-nota { font-size: .75rem; color: var(--s6-tenue); margin-top: .3rem; }
    .s6 .s6-hero-valor { font-size: 3.25rem; font-weight: 600; line-height: 1; letter-spacing: -.01em; margin: .2rem 0 .35rem; }
    .s6 .s6-barras { display: grid; gap: .55rem; }
    .s6 .s6-barra-fila { display: grid; grid-template-columns: minmax(84px, 34%) 1fr auto; align-items: center; gap: .6rem; font-size: .84rem; }
    .s6 .s6-barra-nombre { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--s6-tinta-2); }
    .s6 .s6-barra-pista { height: 14px; border-left: 1px solid var(--s6-base); }
    .s6 .s6-barra { height: 14px; background: var(--s6-verde); border-radius: 0 4px 4px 0; }
    .s6 .s6-barra-valor { font-variant-numeric: tabular-nums; font-weight: 600; min-width: 3.6rem; text-align: right; white-space: nowrap; }
    .s6 .s6-barra-valor small { font-weight: 400; color: var(--s6-tenue); }
    .s6 .s6-seg { display: flex; gap: 2px; height: 28px; width: 100%; }
    .s6 .s6-seg > div { border-radius: 4px; display: flex; align-items: center; padding: 0 .5rem; font-size: .75rem; font-weight: 600; white-space: nowrap; min-width: 0; }
    .s6 .s6-leyenda { list-style: none; padding: 0; margin: .85rem 0 0; display: grid; gap: .4rem; font-size: .84rem; }
    .s6 .s6-leyenda li { display: flex; align-items: center; gap: .5rem; }
    .s6 .s6-punto { width: 10px; height: 10px; border-radius: 3px; flex: none; display: inline-block; }
    .s6 .s6-tabla { width: 100%; font-size: .84rem; margin: 0; }
    .s6 .s6-tabla th { font-size: .7rem; text-transform: uppercase; letter-spacing: .04em; color: var(--s6-tenue); font-weight: 700; border-bottom: 2px solid var(--s6-verde); padding: .45rem .5rem; white-space: nowrap; }
    .s6 .s6-tabla td { padding: .5rem; border-bottom: 1px solid var(--s6-borde); vertical-align: middle; }
    .s6 .s6-num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .s6 .s6-grafico { position: relative; height: 270px; }
    .s6 details.s6-datos { margin-top: .6rem; }
    .s6 details.s6-datos summary { font-size: .78rem; color: var(--s6-verde); cursor: pointer; }
    .s6 .s6-vacio { color: var(--s6-tenue); font-size: .85rem; padding: .75rem 0; }
    .s6 .s6-chat { background: #e9f5ee; border-radius: 10px; padding: .75rem .9rem; white-space: pre-wrap; font-size: .85rem; font-family: inherit; margin: 0; }
    .s6 .s6-chat-usuario { background: #fff; border: 1px solid var(--s6-borde); }
    .s6 .s6-codigo { font-family: ui-monospace, SFMono-Regular, Consolas, monospace; font-size: .8rem; }
    .s6 .badge { font-weight: 600; }
    @media (max-width: 575.98px) {
        .s6 .s6-hero-valor { font-size: 2.6rem; }
        .s6 .s6-barra-fila { grid-template-columns: minmax(70px, 38%) 1fr auto; }
    }
</style>
@endonce
