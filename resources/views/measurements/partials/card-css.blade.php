<style>
    /* Design B — Modern Tiles measurement card (scoped) */
    .mcard { color: #1c1c22; }
    .mcard .mhead { display: flex; justify-content: space-between; align-items: flex-end; padding-bottom: 14px; border-bottom: 2px solid #d4a017; gap: 12px; flex-wrap: wrap; }
    .mcard .mhead h2 { font-size: 24px; font-weight: 800; letter-spacing: .3px; }
    .mcard .mhead h2 span { color: #b8860b; }
    .mcard .mhead .sub { font-size: 12px; color: #8a8a96; margin-top: 3px; }
    .mcard .cno { text-align: right; font-size: 11px; color: #8a8a96; text-transform: uppercase; letter-spacing: .8px; }
    .mcard .cno b { display: block; font-size: 26px; color: #141418; letter-spacing: 0; }
    .mcard .mmeta { display: grid; grid-template-columns: 2fr 1.4fr 1fr 1.2fr; gap: 22px; padding: 18px 0 4px; }
    .mcard .mmeta label { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .8px; color: #b8860b; display: block; margin-bottom: 4px; }
    .mcard .mmeta input, .mcard .mmeta select { width: 100%; border: 0; border-bottom: 1.5px solid #e6e2d6; padding: 6px 2px; font-size: 16px; font-weight: 600; background: transparent; color: #141418; border-radius: 0; }
    .mcard .mmeta input:focus, .mcard .mmeta select:focus { outline: none; border-bottom-color: #d4a017; box-shadow: none; }
    .mcard .mmeta .ro { font-size: 16px; font-weight: 600; padding: 6px 2px; border-bottom: 1.5px solid #e6e2d6; }
    .mcard .mmeta .suit-help { font-size: 11px; color: #a39a7d; margin-top: 5px; line-height: 1.45; }
    .mcard .mmeta #newSuitProfileInput { font-size: 14px; font-weight: 600; }
    .mcard .mmain { display: grid; grid-template-columns: 1fr 340px; gap: 26px; padding-top: 20px; align-items: start; }
    .mcard h3.sec { font-size: 12px; text-transform: uppercase; letter-spacing: 1.4px; color: #141418; margin-bottom: 14px; font-weight: 800; }
    .mcard h3.sec span { color: #b8860b; letter-spacing: .4px; }
    .mcard .mtiles { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
    .mcard .mtile { background: #fff; border: 1.5px solid #eee9da; border-radius: 16px; padding: 16px 12px 12px; text-align: center; box-shadow: 0 4px 16px rgba(20,20,24,.04); }
    .mcard .mtile .lbl { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .7px; color: #141418; }
    .mcard .mtile .lbl small { display: block; font-weight: 400; text-transform: none; letter-spacing: 0; color: #a39a7d; font-size: 11px; margin-top: 1px; }
    .mcard .mtile .num { display: flex; align-items: center; justify-content: center; gap: 6px; margin-top: 8px; }
    .mcard .mtile .step { width: 26px; height: 26px; border-radius: 50%; border: 1.5px solid #e6e2d6; background: #fff; font-size: 15px; color: #b8860b; cursor: pointer; line-height: 1; flex-shrink: 0; }
    .mcard .mtile input { width: 76px; border: 0; text-align: center; font-size: 34px; font-weight: 800; color: #141418; background: transparent; padding: 0; }
    .mcard .mtile input:focus { outline: none; box-shadow: none; }
    .mcard .mtile input::-webkit-outer-spin-button, .mcard .mtile input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    .mcard .mtile input[type=number] { -moz-appearance: textfield; appearance: textfield; }
    .mcard .mtile .bignum { font-size: 34px; font-weight: 800; color: #141418; line-height: 1.2; }
    .mcard .mtile .unit { font-size: 10px; color: #b9b3a0; margin-top: 2px; }
    .mcard .mtile.hot { border-color: #d4a017; box-shadow: 0 6px 20px rgba(212,160,23,.16); }
    .mcard .mtile.err { border-color: #fca5a5; }
    .mcard .mtile .ferr { font-size: 10px; color: #dc2626; margin-top: 4px; }
    .mcard .mtiles-more { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; }
    .mcard .mtile-sm { background: #fff; border: 1.5px solid #eee9da; border-radius: 12px; padding: 10px 8px 8px; text-align: center; }
    .mcard .mtile-sm .lbl { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: #55555f; }
    .mcard .mtile-sm input { width: 100%; border: 0; text-align: center; font-size: 20px; font-weight: 800; color: #141418; background: transparent; padding: 2px 0 0; }
    .mcard .mtile-sm input:focus { outline: none; box-shadow: none; }
    .mcard .mtile-sm input::-webkit-outer-spin-button, .mcard .mtile-sm input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    .mcard .mtile-sm input[type=number] { -moz-appearance: textfield; appearance: textfield; }
    .mcard .mtile-sm .bignum { font-size: 20px; font-weight: 800; color: #141418; }
    .mcard .mpills { display: flex; flex-wrap: wrap; gap: 9px; margin-top: 4px; }
    .mcard .mpill-wrap { position: relative; display: inline-block; }
    .mcard .mpill-input { position: absolute; opacity: 0; pointer-events: none; }
    .mcard .mpill { display: inline-block; border: 1.5px solid #e6e2d6; background: #fff; border-radius: 999px; padding: 8px 15px; font-size: 13px; cursor: pointer; color: #55555f; }
    .mcard .mpill small { color: #a39a7d; margin-left: 5px; font-size: 11px; }
    .mcard .mpill-input:checked + .mpill, .mcard .mpill.on { background: #141418; border-color: #141418; color: #f0b429; font-weight: 700; }
    .mcard .mpill-input:checked + .mpill small, .mcard .mpill.on small { color: #cbb26a; }
    .mcard .mpanel { background: #fff; border: 1.5px solid #eee9da; border-radius: 18px; padding: 18px; box-shadow: 0 4px 16px rgba(20,20,24,.04); }
    .mcard .mgrp { margin-bottom: 16px; }
    .mcard .mgrp:last-child { margin-bottom: 2px; }
    .mcard .mgrp h4 { font-size: 11px; text-transform: uppercase; letter-spacing: .8px; color: #6b5d33; margin-bottom: 8px; font-weight: 700; }
    .mcard .mchips { display: flex; gap: 8px; }
    .mcard .mchip-wrap { position: relative; flex: 1; display: block; }
    .mcard .mchip-input { position: absolute; opacity: 0; pointer-events: none; }
    .mcard .mchip { display: block; flex: 1; border: 1.5px solid #e6e2d6; border-radius: 12px; padding: 8px 4px 6px; text-align: center; cursor: pointer; background: #fff; }
    .mcard .mchip svg { width: 32px; height: 27px; }
    .mcard .mchip .en { display: block; font-size: 10.5px; font-weight: 600; color: #44444e; margin-top: 2px; }
    .mcard .mchip .ur { display: block; font-size: 10px; color: #a8a294; }
    .mcard .mchip-input:checked + .mchip, .mcard .mchip.sel { background: #141418; border-color: #141418; }
    .mcard .mchip-input:checked + .mchip svg path, .mcard .mchip-input:checked + .mchip svg rect, .mcard .mchip-input:checked + .mchip svg line,
    .mcard .mchip.sel svg path, .mcard .mchip.sel svg rect, .mcard .mchip.sel svg line { stroke: #f0b429; }
    .mcard .mchip-input:checked + .mchip svg circle, .mcard .mchip.sel svg circle { fill: #f0b429; }
    .mcard .mchip-input:checked + .mchip .en, .mcard .mchip.sel .en { color: #f0b429; }
    .mcard .mchip-input:checked + .mchip .ur, .mcard .mchip.sel .ur { color: #cbb26a; }
    .mcard .mchip.dim { opacity: .45; cursor: default; }
    .mcard .mfoot { display: flex; gap: 12px; padding-top: 26px; align-items: center; flex-wrap: wrap; }
    .mcard .mbtn { padding: 13px 24px; border-radius: 999px; border: 0; font-size: 14px; font-weight: 700; cursor: pointer; display: inline-block; text-decoration: none; }
    .mcard .mbtn-save { background: #141418; color: #f0b429; }
    .mcard .mbtn-print { background: #d4a017; color: #141418; }
    .mcard .mbtn-order { background: #fff; color: #141418; border: 1.5px solid #141418; }
    .mcard details.mmore { margin-top: 22px; border: 1.5px solid #eee9da; border-radius: 16px; background: #fff; padding: 14px 16px; }
    .mcard details.mmore summary { cursor: pointer; font-size: 12px; text-transform: uppercase; letter-spacing: 1.2px; font-weight: 800; color: #141418; }
    .mcard details.mmore summary span { color: #b8860b; }
    .mcard .mlegacy { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-top: 14px; }
    .mcard .mlegacy label { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .6px; color: #6b5d33; display: block; margin-bottom: 5px; }
    .mcard .mlegacy select { width: 100%; border: 1.5px solid #e6e2d6; border-radius: 10px; padding: 8px; font-size: 13px; background: #fff; }
    @media (max-width: 900px) {
        .mcard .mmain { grid-template-columns: 1fr; }
        .mcard .mmeta { grid-template-columns: 1fr 1fr; }
        .mcard .mtiles { grid-template-columns: repeat(2, 1fr); }
        .mcard .mtiles-more { grid-template-columns: repeat(3, 1fr); }
    }
    @media (max-width: 480px) {
        .mcard .mmeta { grid-template-columns: 1fr; }
        .mcard .mtiles-more { grid-template-columns: repeat(2, 1fr); }
        .mcard .mtile input { font-size: 28px; width: 64px; }
        .mcard .mtile .bignum { font-size: 28px; }
    }
</style>
