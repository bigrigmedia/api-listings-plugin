/**
 * "Download Home Listing" - deterministic PDF export of the listing price sheet.
 *
 * Why this exists: window.print() output varies by device, screen resolution, paper
 * size and the browser's "Background graphics" setting (off by default), so the same
 * listing prints differently for every user. This instead renders the EXISTING
 * `.unit-api-print-container` markup (unchanged) inside an offscreen stage that is
 * always 816px wide (8.5in at 96dpi), re-applies the plugin's own `@media print`
 * rules to it, rasterises it with html2canvas at a fixed scale and places the result
 * on a US Letter page via jsPDF. Every device produces the same file.
 *
 * Listing photos are served from the Legacy parent site without CORS headers, so they
 * are routed through the plugin's same-origin image proxy to keep the canvas clean.
 *
 * After the file downloads it is also opened for the user: a tab is opened
 * synchronously on click (so popup blockers allow it) and pointed at the PDF once it
 * is ready. On phones and tablets that hands the file to the system PDF viewer.
 */
(function () {
    'use strict';

    var cfg = window.brmPriceSheetExport || {};

    var STAGE_CLASS = 'brm-sheet-stage';
    var PAGE_W_IN = 8.5;
    var PAGE_H_IN = 11;
    var MARGIN_IN = 0.25;
    // The stage IS the printable area of a Letter page at 96dpi, so the capture
    // has exactly the aspect ratio jsPDF will place it into and the sheet lands
    // edge to edge inside the margins - no band of white left at the foot.
    var SHEET_WIDTH = (PAGE_W_IN - (MARGIN_IN * 2)) * 96;   // 768px
    var SHEET_HEIGHT = (PAGE_H_IN - (MARGIN_IN * 2)) * 96;  // 1008px
    var SCALE = 2;           // 192dpi raster - sharp in print without an enormous file
    var VIEWER_TTL_MS = 120000;

    /* ------------------------------------------------------------------ */
    /* Image handling                                                      */
    /* ------------------------------------------------------------------ */

    function proxied(url) {
        if (!url) {
            return url;
        }
        try {
            var u = new URL(url, window.location.href);
            if (u.protocol === 'data:' || u.origin === window.location.origin) {
                return u.href;
            }
            if (cfg.proxy && (cfg.allowedHosts || []).indexOf(u.hostname) !== -1) {
                return cfg.proxy + (cfg.proxy.indexOf('?') === -1 ? '?' : '&') + 'url=' + encodeURIComponent(u.href);
            }
            return u.href;
        } catch (e) {
            return url;
        }
    }

    function backgroundUrl(el) {
        var match = /url\((['"]?)(.*?)\1\)/.exec(el.style.backgroundImage || '');
        return match && match[2] ? match[2] : '';
    }

    function preloadImages(root) {
        var urls = [];
        Array.prototype.forEach.call(root.querySelectorAll('img'), function (img) {
            if (img.getAttribute('src')) {
                urls.push(img.getAttribute('src'));
            }
        });
        Array.prototype.forEach.call(root.querySelectorAll('[style*="background-image"]'), function (el) {
            var url = backgroundUrl(el);
            if (url) {
                urls.push(url);
            }
        });

        // Warming the HTTP cache is not enough: html2canvas reads naturalWidth
        // off the elements it is handed, and anything still decoding measures
        // 0x0 and is silently skipped. SVG community logos lose that race the
        // most often because they carry only a viewBox, so an unloaded one has
        // no width to lay out with either. Wait on the real nodes as well.
        var warmed = urls.map(function (url) {
            return new Promise(function (resolve) {
                var img = new Image();
                img.crossOrigin = 'anonymous';
                img.onload = img.onerror = function () { resolve(); };
                img.src = url;
            });
        });

        var settled = Array.prototype.map.call(root.querySelectorAll('img'), function (img) {
            if (img.complete && img.naturalWidth) {
                return Promise.resolve();
            }
            return new Promise(function (resolve) {
                img.addEventListener('load', resolve, { once: true });
                img.addEventListener('error', resolve, { once: true });
                setTimeout(resolve, 15000);
            });
        });

        return Promise.all(warmed.concat(settled));
    }

    /**
     * html2canvas re-reads every image's intrinsic size from its own cloned copy of
     * the document. An SVG that carries only a viewBox - which is what every Legacy
     * community logo is - measures 0x0 there, and an image with no intrinsic size is
     * skipped without a word, so the logo simply went missing from the sheet while
     * its 80px slot stayed behind as white space. Baking each SVG into a PNG of
     * exactly the box it occupies removes the guesswork: html2canvas then only ever
     * sees a bitmap with real dimensions. The letterboxing `object-fit: contain`
     * would have done is baked in here, because html2canvas does not honour it.
     */
    function isSvgSource(src) {
        return /\.svg(\?|#|$)/i.test(src)
            || src.indexOf('image/svg') !== -1
            || /[?&]url=[^&]*%2[Ee]svg/i.test(src);
    }

    function rasteriseSvgImages(root) {
        var images = Array.prototype.filter.call(root.querySelectorAll('img'), function (img) {
            return isSvgSource(img.getAttribute('src') || '');
        });

        return Promise.all(images.map(function (img) {
            return new Promise(function (resolve) {
                var probe = new Image();
                probe.crossOrigin = 'anonymous';
                probe.onerror = function () { resolve(); };
                probe.onload = function () {
                    try {
                        var rect = img.getBoundingClientRect();
                        var boxW = Math.max(1, Math.round(rect.width));
                        var boxH = Math.max(1, Math.round(rect.height));
                        var natW = probe.naturalWidth || boxW;
                        var natH = probe.naturalHeight || boxH;
                        var fit = Math.min(boxW / natW, boxH / natH);
                        var drawW = natW * fit;
                        var drawH = natH * fit;

                        var canvas = document.createElement('canvas');
                        canvas.width = boxW * SCALE;
                        canvas.height = boxH * SCALE;
                        var ctx = canvas.getContext('2d');
                        ctx.scale(SCALE, SCALE);
                        ctx.drawImage(probe, (boxW - drawW) / 2, (boxH - drawH) / 2, drawW, drawH);

                        var png = canvas.toDataURL('image/png');
                        img.removeAttribute('crossorigin');
                        img.setAttribute('src', png);
                    } catch (e) {
                        resolve(); // tainted canvas or no 2d context - keep the original
                        return;
                    }
                    // the swapped-in data URI needs a moment of its own to decode
                    if (img.complete && img.naturalWidth) {
                        resolve();
                        return;
                    }
                    img.addEventListener('load', resolve, { once: true });
                    img.addEventListener('error', resolve, { once: true });
                    setTimeout(resolve, 5000);
                };
                probe.src = img.getAttribute('src');
            });
        }));
    }

    /* ------------------------------------------------------------------ */
    /* Offscreen stage that mirrors the printed sheet                      */
    /* ------------------------------------------------------------------ */

    // Only this plugin's own stylesheets may contribute to the stage. Host themes
    // ship their own print CSS that re-styles the very same class names and loads
    // AFTER ours (Hacienda Village's `shame/print.css` drew a 2px white
    // border-bottom under `.print-details__item` and `.print-contact-info`; Lake
    // Griffin Isles' carries `.print-logo { height: 90px }`). Lifting those onto
    // the stage made the exported PDF drift from site to site, which is the exact
    // thing this exporter exists to prevent - so they are filtered out here rather
    // than out-specified one selector at a time. This does NOT affect the site's
    // own browser printing; it only decides what reaches the offscreen stage.
    function isPluginStyleSheet(sheet) {
        var href = (sheet && sheet.href) || '';
        if (!href) {
            return false; // inline <style> blocks belong to the page/theme
        }
        return href.indexOf('/plugins/listings-api/') !== -1;
    }

    // Lift every rule out of the plugin's `@media print` blocks and re-scope it to the
    // stage, so the clone renders on screen exactly as it would on paper.
    function collectPrintRules() {
        var css = '';
        for (var i = 0; i < document.styleSheets.length; i++) {
            if (!isPluginStyleSheet(document.styleSheets[i])) {
                continue; // host theme / other plugin print CSS must not reach the stage
            }
            var rules;
            try {
                rules = document.styleSheets[i].cssRules;
            } catch (e) {
                continue; // cross-origin stylesheet, not readable
            }
            if (!rules) {
                continue;
            }
            for (var j = 0; j < rules.length; j++) {
                var rule = rules[j];
                if (rule.type === CSSRule.MEDIA_RULE && /print/.test(rule.media.mediaText)) {
                    for (var k = 0; k < rule.cssRules.length; k++) {
                        css += scopeRule(rule.cssRules[k]);
                    }
                }
            }
        }
        return css;
    }

    function scopeRule(rule) {
        if (rule.type !== CSSRule.STYLE_RULE) {
            return ''; // nested @media / @page are not meaningful on the stage
        }
        var selectors = rule.selectorText.split(',').map(function (selector) {
            return '.' + STAGE_CLASS + ' ' + selector.trim();
        });
        return selectors.join(', ') + ' { ' + rule.style.cssText + ' }\n';
    }

    /**
     * html2canvas works out where a glyph's baseline sits by dropping a 1x1 probe
     * image next to a sample of the text and reading back its offset - the probe
     * has to stay an inline, baseline-aligned box for that measurement to mean
     * anything. Legacy themes ship a blanket `img { display: block }`, which puts
     * the probe on the NEXT line: every measured baseline came back a whole line
     * too deep, so every run of text was painted several pixels below where the
     * browser had laid it out while boxes and images stayed put. That is what
     * pushed the footer text off-centre and left the list bullets stranded above
     * their labels. The rule is global because the probe is appended to <body>,
     * and it lives and dies with the stage.
     */
    var PROBE_FIX = 'img[width="1"][height="1"] { display: inline !important; vertical-align: baseline !important; }\n';

    function stageStyles() {
        var s = '.' + STAGE_CLASS + ' ';
        return PROBE_FIX
            + collectPrintRules()
            + s + '.unit-api-print-container { display: flex !important; flex-direction: column; margin: 0 !important; padding: 0 !important; width: ' + SHEET_WIDTH + 'px; min-height: ' + SHEET_HEIGHT + 'px; box-sizing: border-box; background: #fff; }\n'
            + s + '.api-print-container { max-width: none; padding: 0; }\n'
            + s + '* { -webkit-print-color-adjust: exact; print-color-adjust: exact; }\n'
            // html2canvas cannot rasterise a -webkit-box line clamp, so release it
            // for the capture and let the spacer bar absorb the height difference.
            + s + '.print-title { display: block !important; -webkit-line-clamp: unset !important; overflow: visible !important; max-height: none !important; }\n'
            + s + '.print-description__content, ' + s + '.print-description__content * { display: block !important; -webkit-line-clamp: unset !important; overflow: visible !important; max-height: none !important; }\n';
    }

    function buildStage() {
        var source = document.querySelector('.unit-api-print-container');
        if (!source) {
            throw new Error('Listing sheet markup not found on this page');
        }

        var stage = document.createElement('div');
        stage.className = STAGE_CLASS;
        stage.setAttribute('aria-hidden', 'true');
        stage.style.cssText = 'position:absolute;left:0;top:0;width:' + SHEET_WIDTH + 'px;background:#fff;z-index:-1;opacity:0;pointer-events:none;';

        var style = document.createElement('style');
        style.textContent = stageStyles();

        var clone = source.cloneNode(true);
        Array.prototype.forEach.call(clone.querySelectorAll('img'), function (img) {
            var src = img.getAttribute('src');
            if (src) {
                img.setAttribute('crossorigin', 'anonymous');
                img.setAttribute('src', proxied(src));
            }
        });
        Array.prototype.forEach.call(clone.querySelectorAll('[style*="background-image"]'), function (el) {
            var url = backgroundUrl(el);
            if (url) {
                el.style.backgroundImage = 'url("' + proxied(url) + '")';
            }
        });

        stage.appendChild(style);
        stage.appendChild(clone);
        document.body.appendChild(stage);
        return { stage: stage, clone: clone };
    }

    function renderCanvas() {
        if (typeof window.html2canvas !== 'function') {
            return Promise.reject(new Error('html2canvas failed to load'));
        }

        var built = buildStage();
        var fontsReady = (document.fonts && document.fonts.ready) ? document.fonts.ready : Promise.resolve();

        return fontsReady
            .then(function () { return preloadImages(built.clone); })
            .then(function () { return rasteriseSvgImages(built.clone); })
            .then(function () {
                return window.html2canvas(built.clone, {
                    scale: SCALE,
                    useCORS: true,
                    allowTaint: false,
                    backgroundColor: '#ffffff',
                    width: SHEET_WIDTH,
                    windowWidth: SHEET_WIDTH,
                    imageTimeout: 20000,
                    logging: false
                });
            })
            .then(function (canvas) {
                built.stage.remove();
                return canvas;
            }, function (err) {
                built.stage.remove();
                throw err;
            });
    }

    /* ------------------------------------------------------------------ */
    /* PDF                                                                 */
    /* ------------------------------------------------------------------ */

    function makePdf(canvas) {
        var jsPDF = window.jspdf && window.jspdf.jsPDF;
        if (!jsPDF) {
            throw new Error('jsPDF failed to load');
        }

        var pdf = new jsPDF({ unit: 'in', format: 'letter', orientation: 'portrait', compress: true });

        // Always one Letter page: fit the sheet inside the margins, never crop it.
        var availW = PAGE_W_IN - (MARGIN_IN * 2);
        var availH = PAGE_H_IN - (MARGIN_IN * 2);
        var ratio = canvas.height / canvas.width;
        var drawW = availW;
        var drawH = drawW * ratio;
        if (drawH > availH) {
            drawH = availH;
            drawW = drawH / ratio;
        }

        pdf.addImage(
            canvas.toDataURL('image/jpeg', 0.92),
            'JPEG',
            (PAGE_W_IN - drawW) / 2,
            MARGIN_IN,
            drawW,
            drawH,
            undefined,
            'FAST'
        );
        return pdf;
    }

    // Produces the PDF in memory without saving. Exposed for testing.
    function build(fileBase) {
        var base = fileBase || cfg.fileBase || 'home-listing';
        return renderCanvas().then(function (canvas) {
            var pdf = makePdf(canvas);
            return {
                blob: pdf.output('blob'),
                filename: base + '.pdf',
                width: canvas.width,
                height: canvas.height
            };
        });
    }

    /* ------------------------------------------------------------------ */
    /* Download + open                                                     */
    /* ------------------------------------------------------------------ */

    function download(blob, filename) {
        var url = URL.createObjectURL(blob);
        var link = document.createElement('a');
        link.href = url;
        link.download = filename;
        link.rel = 'noopener';
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(function () { URL.revokeObjectURL(url); }, 10000);
    }

    // A tab opened during the click handler survives popup blockers; it is parked on a
    // holding message while the PDF renders, then pointed at the finished file.
    function openViewerTab() {
        var viewer = null;
        try {
            viewer = window.open('', '_blank');
        } catch (e) {
            viewer = null;
        }
        if (viewer && viewer.document) {
            try {
                viewer.document.write(
                    '<!doctype html><title>Home Listing</title>'
                    + '<body style="margin:0;display:flex;align-items:center;justify-content:center;'
                    + 'height:100vh;font:16px/1.5 -apple-system,Segoe UI,Roboto,sans-serif;color:#444;background:#f5f5f5">'
                    + 'Preparing your home listing PDF&hellip;</body>'
                );
                viewer.document.close();
            } catch (e) {
                /* cross-origin or blocked - the download still happens */
            }
        }
        return viewer;
    }

    function showInViewer(viewer, blob, button) {
        var url = URL.createObjectURL(blob);
        var opened = false;
        try {
            if (viewer && !viewer.closed) {
                viewer.location.href = url;
                opened = true;
            }
        } catch (e) {
            opened = false;
        }
        if (!opened) {
            try {
                opened = !!window.open(url, '_blank');
            } catch (e) {
                opened = false;
            }
        }
        // If the browser blocked the tab, leave the user a one-click way in: their click
        // on this link is a fresh gesture, which is never blocked.
        if (!opened) {
            addOpenLink(button, url);
        }
        // Keep the object URL alive long enough for the viewer to load it.
        setTimeout(function () { URL.revokeObjectURL(url); }, VIEWER_TTL_MS);
        return opened;
    }

    function addOpenLink(button, url) {
        if (!button || !button.parentNode) {
            return;
        }
        var existing = button.parentNode.querySelector('.api-listing-open-pdf');
        if (existing) {
            existing.remove();
        }
        var link = document.createElement('a');
        link.className = 'api-listing-open-pdf';
        link.href = url;
        link.target = '_blank';
        link.rel = 'noopener';
        link.textContent = 'Open the PDF';
        button.parentNode.insertBefore(link, button.nextSibling);
        setTimeout(function () { link.remove(); }, VIEWER_TTL_MS);
    }

    function exportSheet(button) {
        var label = button.getAttribute('data-label') || button.textContent.trim();
        button.setAttribute('data-label', label);
        var viewer = openViewerTab();

        button.disabled = true;
        button.classList.add('is-busy');
        button.textContent = 'Preparing…';

        return build(button.getAttribute('data-file-base'))
            .then(function (result) {
                download(result.blob, result.filename);
                showInViewer(viewer, result.blob, button);
                button.textContent = label;
            })
            .catch(function (err) {
                if (viewer && !viewer.closed) {
                    try { viewer.close(); } catch (e) { /* noop */ }
                }
                if (window.console) {
                    console.error('[listings-api] home listing PDF export failed', err);
                }
                button.textContent = 'Download failed – please retry';
                setTimeout(function () { button.textContent = label; }, 5000);
            })
            .then(function () {
                button.disabled = false;
                button.classList.remove('is-busy');
            });
    }

    document.addEventListener('click', function (e) {
        var button = e.target.closest ? e.target.closest('[data-home-listing-export]') : null;
        if (!button || button.disabled) {
            return;
        }
        e.preventDefault();
        exportSheet(button);
    });

    window.brmPriceSheetExport = Object.assign(cfg, { build: build, renderCanvas: renderCanvas });
})();
