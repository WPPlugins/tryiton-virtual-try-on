// GENERATED from tryiton/shared/widget/woocommerce.js + widget/core.js by tryiton/shared/sync.mjs. Do not edit here.
(function () {
  "use strict";

  // Several placements can load this asset (Shopify block and embed; WooCommerce hook, shortcode and block). The first
  // run already drained the config queue.
  if (window.__tryitonWidgetLoaded) return;
  window.__tryitonWidgetLoaded = true;

  // Store language tag (lowercase) -> supported locale, from tryiton/shared/locales.js.
  var WIDGET_LOCALES = {
    de: "de",
    en: "en",
    es: "es",
    fr: "fr",
    it: "it",
    ja: "ja",
    ko: "ko",
    nl: "nl",
    pl: "pl",
    pt: "pt-BR",
    "pt-br": "pt-BR",
    tr: "tr",
  };

  // ---------------------------------------------------------------------------------------------------------------
  // Platform adapter: WooCommerce. Defines what core.js expects (see the list at the top of core.js).
  // ---------------------------------------------------------------------------------------------------------------

  // Read by core.js for the embed URL (?platform=), so the embed can tell the platforms apart.
  var PLATFORM = "woocommerce";

  // Printed by the plugin before this script (Storefront/Assets.php).
  var SETTINGS = window.tryitonSettings || {};

  // Only used if config.ingestUrl is missing.
  var INGEST_URL_FALLBACK = "https://tryiton.now/api/v1/embed/storefront-event";

  var CONFIGURE_HINT = "Configure the widget in the TryItOn plugin settings.";

  // Shopper-facing strings come translated from WordPress; the English fallback keeps the widget usable without them.
  function t(key, fallback) {
    var strings = SETTINGS.i18n || {};
    return typeof strings[key] === "string" && strings[key] ? strings[key] : fallback;
  }

  // The plugin prints the site's locale only for supported non-English sites (tryitonSettings.locale, e.g. "de", from
  // Storefront/Assets.php); otherwise the page's own language (<html lang>, which multilingual plugins set per page).
  function storeLocale(config) {
    return config.locale || SETTINGS.locale || document.documentElement.lang;
  }

  var VISITOR_COOKIE = SETTINGS.cookieName || "tryiton_vid";
  var VISITOR_COOKIE_MAX_AGE = 365 * 24 * 60 * 60;

  // WooCommerce gallery markup: classic gallery, the featured image class and the product image block.
  var GALLERY_SELECTORS =
    ".woocommerce-product-gallery__image img, .wp-post-image, .wc-block-components-product-image img, .woocommerce-product-gallery img";
  // The slider's current slide wins over document order, so a swiped gallery tries on the photo on screen.
  var ACTIVE_GALLERY_SELECTOR = ".woocommerce-product-gallery__image.flex-active-slide img";

  // Off until the merchant switches on "Track conversions". A consent plugin (WP Consent API), when present, must agree too.
  function isTrackingAllowed() {
    if (SETTINGS.trackConversions !== true) return false;
    if (typeof window.wp_has_consent === "function") return !!window.wp_has_consent("statistics");
    return true;
  }

  function readVisitorCookie() {
    var match = document.cookie.match(new RegExp("(?:^|;\\s*)" + VISITOR_COOKIE + "=([^;]+)"));
    return match ? match[1] : undefined;
  }

  function writeVisitorCookie(value, maxAge) {
    document.cookie =
      VISITOR_COOKIE + "=" + value + "; path=/; max-age=" + maxAge + "; SameSite=Lax" +
      (window.location.protocol === "https:" ? "; Secure" : "");
  }

  function randomVisitorId() {
    var c = window.crypto;
    if (c && typeof c.randomUUID === "function") return c.randomUUID();
    var bytes = new Uint8Array(16);
    if (c && typeof c.getRandomValues === "function") c.getRandomValues(bytes);
    else for (var i = 0; i < bytes.length; i++) bytes[i] = Math.floor(Math.random() * 256);
    var hex = "";
    for (var j = 0; j < bytes.length; j++) hex += ("0" + bytes[j].toString(16)).slice(-2);
    return hex;
  }

  // First-party visitor id (tryiton_vid), the same id the plugin copies onto orders. Created only with consent.
  function getVisitorId() {
    if (!isTrackingAllowed()) return undefined;
    var id = readVisitorCookie();
    if (id) return id;
    writeVisitorCookie(randomVisitorId(), VISITOR_COOKIE_MAX_AGE);
    return readVisitorCookie();
  }

  // WP Consent API broadcasts changes; drop the id on revoke so the server stops attributing this shopper.
  document.addEventListener("wp_listen_for_consent_change", function (e) {
    var changed = (e && e.detail) || {};
    if (changed.statistics === "deny") writeVisitorCookie("", 0);
  });

  // Prefer the theme's own product form (variation validation, AJAX add-to-cart plugins); fall back to the
  // ?add-to-cart= URL, which works for simple products.
  function platformAddToCart(config) {
    var form = document.querySelector("form.cart");
    if (form) {
      // Simple products carry the product id on the submit button, so it must be the submitter.
      var submitter = form.querySelector('button[name="add-to-cart"], .single_add_to_cart_button');
      if (typeof form.requestSubmit === "function") {
        if (submitter && submitter.type === "submit") form.requestSubmit(submitter);
        else form.requestSubmit();
      } else {
        if (submitter && submitter.name && !form.querySelector('input[name="' + submitter.name + '"]')) {
          var hidden = document.createElement("input");
          hidden.type = "hidden";
          hidden.name = submitter.name;
          hidden.value = submitter.value;
          form.appendChild(hidden);
        }
        form.submit();
      }
      return;
    }

    if (!config.productId) {
      console.warn("[TryItOn] Couldn't find a product form or product to add to cart.");
      return;
    }
    try {
      var url = new URL(window.location.href);
      url.searchParams.set("add-to-cart", String(config.productId));
      window.location.href = url.toString();
    } catch (err) {
      console.warn("[TryItOn] Add to cart error:", err);
    }
  }

  // Strips WordPress size and big-image suffixes (shirt-1024x768.jpg, shirt-scaled.jpg → shirt.jpg).
  function imageBase(url) {
    try {
      var path = new URL(url, window.location.href).pathname.toLowerCase().split("?")[0];
      return path.replace(/(?:-scaled|-\d+x\d+)+(\.[a-z0-9]+)$/i, "$1");
    } catch (e) {
      return url || "";
    }
  }

  // ---------------------------------------------------------------------------------------------------------------
  // Shared widget: button, modal, iframe, busy confirm, live/streaming, floating overlay, impression beacon.
  // ---------------------------------------------------------------------------------------------------------------

  var CORNER_RADIUS_MAP = {
    none: "0px",
    small: "4px",
    medium: "8px",
    large: "12px",
    pill: "9999px",
  };

  var PADDING_MAP = {
    small: "8px 16px",
    medium: "12px 22px",
    large: "16px 30px",
  };

  var FONT_SIZE_MAP = {
    small: "13px",
    medium: "15px",
    large: "17px",
  };

  var ALIGN_MAP = {
    left: "flex-start",
    center: "center",
    right: "flex-end",
  };

  var CAMERA_SVG = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>';

  var SPARKLES_SVG = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/><path d="M20 3v4"/><path d="M22 5h-4"/><path d="M4 17v2"/><path d="M5 18H3"/></svg>';

  var SHIRT_SVG = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.57a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.57a2 2 0 0 0-1.34-2.23z"/></svg>';

  // Category glyphs from the embed's TryonInnerGlyph, recolored to currentColor with tightened viewBoxes.
  var TOPS_SVG = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="11 13 26 26" fill="currentColor"><g transform="translate(13 15.2) scale(0.0344)"><path d="M638 121c-3.3-9.8-10.2-17.8-19.5-22.4L420.2 0c-9.5 13.2-28.4 50.3-100.2 50.3-72.4 0-91.1-37.7-100.2-50.3L21.6 98.6C12.3 103.2 5.3 111.2 2 121c-3.3 9.9-2.6 20.4 2.1 29.7l53 106.2c9.6 19.2 33 27 51.6 17.7l24-11.3c5.3-2.5 11.4 1.4 11.4 7.2v185.3c0 31 25.1 56.2 56 56.2h240c30.9 0 56-25.2 56-56.2V270.6c0-5.9 6.1-9.7 11.4-7.2l23.5 11.1c19.1 9.7 42.5 1.8 52.1-17.4l53-106.2c4.4-9.5 5.2-20 1.9-29.9zm-94 106.4l-73.2-34.6c-10.6-5-22.8 2.7-22.8 14.5v248.6c0 4.4-3.6 8-8 8H200c-4.4 0-8-3.6-8-8V207.3c0-11.7-12.2-19.5-22.8-14.5L96 227.4l-44.8-89.9 155.5-77.3c26.4 24 67.8 38.3 113.3 38.3s86.9-14.3 113.2-38.2l155.5 77.3-44.7 89.8z"/></g></svg>';

  var BOTTOMS_SVG = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="12 12 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><g transform="translate(13 13) scale(1.375)" stroke-width="1.5"><path d="M12.1067 3.33398V2.66732C12.1067 2.03865 12.1067 1.72465 11.9067 1.52932C11.7061 1.33398 11.3834 1.33398 10.7381 1.33398H5.26207C4.61673 1.33398 4.29407 1.33398 4.0934 1.52932C3.89273 1.72465 3.8934 2.03865 3.8934 2.66732V3.33398M12.1067 3.33398L13.8767 13.102C14.0081 13.8287 14.0741 14.1907 13.8687 14.4287C13.6641 14.6673 13.2854 14.6673 12.5287 14.6673H11.7487C11.2621 14.6673 11.0181 14.6673 10.8367 14.5367C10.6554 14.4067 10.5834 14.18 10.4407 13.726L9.30873 10.1427C8.7734 8.44732 8.5054 7.60065 8.00007 7.60065C7.49473 7.60065 7.22673 8.44798 6.6914 10.1427L5.56007 13.726C5.41673 14.1793 5.3454 14.406 5.16407 14.5367C4.98273 14.6673 4.73807 14.6673 4.25073 14.6673H3.4714C2.71473 14.6673 2.33607 14.6673 2.1314 14.4293C1.92607 14.1907 1.9914 13.828 2.1234 13.1027L3.8934 3.33398M12.1067 3.33398H3.8934"/><path d="M6.6665 5.18598L7.99984 3.33398L9.99984 6.66732"/></g></svg>';

  var FULLBODY_SVG = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="6 6 36 36" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="24" cy="13" r="4"/><path d="M24 18 V30"/><path d="M24 21 L18 27 M24 21 L30 27"/><path d="M24 30 L19 41 M24 30 L29 41"/></svg>';

  var EYEWEAR_SVG = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="10 11 28 28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18.5" cy="24" r="4.5"/><circle cx="29.5" cy="24" r="4.5"/><path d="M23 24 H25 M14 24 L11.5 22 M34 24 L36.5 22"/></svg>';

  var FOOTWEAR_SVG = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="9 9 30 30" fill="none"><g transform="translate(11.3 16) scale(0.46)" fill="currentColor" stroke="currentColor" stroke-width="3" stroke-linejoin="round" stroke-linecap="round"><g transform="translate(-440.619 -488.733)"><path d="M441.619,523.472a1,1,0,0,1-1-1c0-5.879,10.383-11.812,11.567-12.469a.991.991,0,0,1,.872-.048,27.121,27.121,0,0,0,8.771,1.939h0a6.444,6.444,0,0,0,4.409-1.306c6.907-6.23,24.032-21.45,24.2-21.6a1,1,0,0,1,1.37.039c4.221,4.214,3.892,14.047,3.876,14.463,0,2.359-1.93,2.824-4.167,3.366a29.336,29.336,0,0,0-11.1,4.954q-2.175,1.537-4.107,2.929c-7.329,5.252-12.17,8.721-15.748,8.723Zm11.129-11.488c-2.9,1.681-8.968,5.866-9.984,9.487l17.8-.011c2.936,0,7.821-3.5,14.584-8.349,1.293-.925,2.664-1.908,4.118-2.936a31.138,31.138,0,0,1,11.788-5.266c2.443-.59,2.638-.761,2.638-1.458,0-.124.275-8.322-2.677-12.3-3.4,3.028-17.368,15.448-23.435,20.919a8.328,8.328,0,0,1-5.749,1.822h0A27.96,27.96,0,0,1,452.748,511.984Z"/><path d="M485.329,523.442a1,1,0,0,1-1-.985c-.006-.406-.141-9.943-.141-10.833,0-1.24-.436-1.734-.811-1.781a1.015,1.015,0,0,1-.946-1,1,1,0,0,1,1-1h0a.1.1,0,0,1,.017,0,63.393,63.393,0,0,0,8.123-3.051,1,1,0,0,1,1.15,1.573c-.022.026-2.546,3.081-2.542,9.149l.005,6.923a1,1,0,0,1-1,1l-3.858,0Zm.326-14.16a4.706,4.706,0,0,1,.533,2.341c0,.709.091,7.287.126,9.818h1.872l-.005-5.923a19.618,19.618,0,0,1,1.467-7.754C488.318,508.3,486.853,508.875,485.655,509.282Z"/></g></g></svg>';

  var HEADWEAR_SVG = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="10 9 28 28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 27 C15 15 33 15 33 27"/><path d="M13 27 H35 V30 H13 Z"/><path d="M19 27 V30 M24 27 V30 M29 27 V30"/></svg>';

  var JEWELRY_SVG = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="11 12 26 26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 20 L19 15 H29 L34 20 L24 35 Z M14 20 H34 M19 15 L24 20 L29 15 M24 20 V35"/></svg>';

  var ACCESSORIES_SVG = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="10 10 28 28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="24" cy="24" r="6"/><path d="M20.5 18.5 L21 13 H27 L27.5 18.5 M20.5 29.5 L21 35 H27 L27.5 29.5 M24 24 V20.5 M24 24 H27"/></svg>';

  var ICON_MAP = {
    camera: CAMERA_SVG,
    sparkles: SPARKLES_SVG,
    shirt: SHIRT_SVG,
    tops: TOPS_SVG,
    bottoms: BOTTOMS_SVG,
    fullbody: FULLBODY_SVG,
    eyewear: EYEWEAR_SVG,
    footwear: FOOTWEAR_SVG,
    headwear: HEADWEAR_SVG,
    jewelry: JEWELRY_SVG,
    accessories: ACCESSORIES_SVG,
  };

  var ICON_SIZE_MAP = {
    small: 16,
    medium: 18,
    large: 20,
  };

  function sizeIcon(svg, px) {
    return svg ? svg.replace(/\bwidth="\d+" height="\d+"/, 'width="' + px + '" height="' + px + '"') : "";
  }

  function buildIconHtml(config) {
    var hasIcon = config.iconType && config.iconType !== "none";
    return hasIcon ? sizeIcon(ICON_MAP[config.iconType], ICON_SIZE_MAP[config.buttonSize] || ICON_SIZE_MAP.medium) : "";
  }

  var DEFAULT_LOCALE = "en";

  // The label both platforms prefill. A store that kept it gets it in the shopper's language; text the merchant
  // typed stays as typed.
  var DEFAULT_BUTTON_TEXT = "Try it on virtually";

  function buttonLabel(config) {
    var text = config.buttonText || "";
    return text === DEFAULT_BUTTON_TEXT ? t("buttonText", DEFAULT_BUTTON_TEXT) : text;
  }

  // The store's language as a supported locale ("de_DE" -> "de", "pt-PT" -> "pt-BR"), the same match resolveLocale
  // makes for one tag. Unknown, missing or malformed means English.
  function resolveStoreLocale(tag) {
    if (typeof tag !== "string" || !tag) return DEFAULT_LOCALE;
    var lower = tag.replace(/_/g, "-").toLowerCase();
    var language = lower.split("-")[0];
    if (Object.prototype.hasOwnProperty.call(WIDGET_LOCALES, lower)) return WIDGET_LOCALES[lower];
    if (Object.prototype.hasOwnProperty.call(WIDGET_LOCALES, language)) return WIDGET_LOCALES[language];
    return DEFAULT_LOCALE;
  }

  function buildButton(config) {
    var btn = document.createElement("button");
    btn.className = "tryiton-btn";
    btn.type = "button";

    var padding = PADDING_MAP[config.buttonSize] || PADDING_MAP.medium;
    var fontSize = FONT_SIZE_MAP[config.buttonSize] || FONT_SIZE_MAP.medium;
    var radius = CORNER_RADIUS_MAP[config.cornerRadius] || CORNER_RADIUS_MAP.medium;
    var bgColor = config.buttonPrimaryColor || "#053369";
    var textColor = config.buttonTextColor || "#ffffff";

    var isOutline = config.buttonFill === "outline";
    var isFullWidth = config.buttonStyle === "full_width";

    btn.style.cssText = [
      // inline-flex so the wrapper's alignment is visible
      "display: " + (isFullWidth ? "flex" : "inline-flex"),
      "align-items: center",
      "justify-content: center",
      "gap: 10px",
      "padding: " + padding,
      "font-size: " + fontSize,
      "font-weight: " + (config.fontWeight || "500"),
      "color: " + (isOutline ? bgColor : textColor),
      "background-color: " + (isOutline ? "transparent" : bgColor),
      "border: " + (isOutline ? "2px solid " + bgColor : "none"),
      "border-radius: " + radius,
      "cursor: pointer",
      "transition: opacity 0.2s ease",
      isFullWidth ? "width: 100%" : "",
    ].filter(Boolean).join("; ");

    var label = "<span>" + escapeHtml(buttonLabel(config) || t("buttonText", DEFAULT_BUTTON_TEXT)) + "</span>";
    btn.innerHTML = buildIconHtml(config) + label;

    btn.addEventListener("mouseover", function () {
      btn.style.opacity = "0.92";
    });
    btn.addEventListener("mouseout", function () {
      btn.style.opacity = "1";
    });

    return btn;
  }

  // offsetParent is null under display:none, which filters hidden carousel slides and lightbox clones.
  function isVisibleImg(el) {
    if (!el || !el.src) return false;
    if (el.classList && el.classList.contains("tryiton-overlay-btn")) return false;
    if (el.offsetParent === null) return false;
    return el.clientWidth > 0 && el.clientHeight > 0;
  }

  // The visible product image: merchant selector (img or container), known gallery selectors, then the largest <img>.
  function findGarmentImageEl(customSelector) {
    if (customSelector) {
      try {
        var node = document.querySelector(customSelector);
        if (node) {
          var customImg = node.tagName === "IMG" ? node : node.querySelector("img");
          if (isVisibleImg(customImg)) return customImg;
        }
      } catch (e) { /* invalid selector: ignore and auto-detect */ }
    }

    var active = ACTIVE_GALLERY_SELECTOR ? document.querySelector(ACTIVE_GALLERY_SELECTOR) : null;
    if (isVisibleImg(active) && active.clientWidth >= 200) return active;

    var els = document.querySelectorAll(GALLERY_SELECTORS);
    for (var j = 0; j < els.length; j++) {
      if (isVisibleImg(els[j]) && els[j].clientWidth >= 200) return els[j];
    }

    var imgs = document.querySelectorAll("img");
    var best = null;
    var bestArea = 0;
    for (var i = 0; i < imgs.length; i++) {
      var im = imgs[i];
      if (!isVisibleImg(im)) continue;
      var w = im.clientWidth;
      var h = im.clientHeight;
      if (w < 200 || h < 200) continue; // skip thumbnails / icons / swatches
      var area = w * h;
      if (area > bestArea) {
        bestArea = area;
        best = im;
      }
    }
    return best;
  }

  function sameImage(a, b) {
    return !!a && !!b && imageBase(a) === imageBase(b);
  }

  function getGarmentImage(config) {
    var el = findGarmentImageEl(config.imageSelector);
    var shown = el && el.src ? el.src : "";

    // Merchant try-on image replaces the featured shot, but yields to a variant image the shopper picked.
    if (config.tryonImage) {
      if (!shown || sameImage(shown, config.featuredImage)) return config.tryonImage;
      return shown;
    }

    if (shown) return shown;
    return config.featuredImage || (config.productImages && config.productImages[0]) || "";
  }

  function openTryOnModal(config) {
    var garmentImage = getGarmentImage(config);
    if (!garmentImage) {
      console.warn("[TryItOn] No garment image found for product.");
      sendWidgetBeacon(config, "widget_error", { stage: "open", reason: "no_garment_image" });
      return;
    }
    if (!config.siteKey) {
      console.warn("[TryItOn] Missing site key. " + CONFIGURE_HINT);
      return;
    }

    sendWidgetOpen(config);

    var embedUrl = config.embedUrl + "?site_key=" + encodeURIComponent(config.siteKey) + "&garment_image=" + encodeURIComponent(garmentImage) + "&category=" + encodeURIComponent(config.category || "clothing") + "&subcategory=" + encodeURIComponent(config.subcategory || "tops");
    if (config.productId) embedUrl += "&product_id=" + encodeURIComponent(config.productId);
    if (config.productTitle) embedUrl += "&product_title=" + encodeURIComponent(config.productTitle);
    var visitorId = getVisitorId();
    if (visitorId) embedUrl += "&visitor_id=" + encodeURIComponent(visitorId);
    // Store identity for the embed's per-merchant analytics (PostHog group): host only, never a path or query.
    if (window.location.host) embedUrl += "&shop=" + encodeURIComponent(window.location.host);
    if (typeof PLATFORM === "string") embedUrl += "&platform=" + PLATFORM;
    // English stores keep the URL they always had: the embed defaults to English.
    var locale = resolveStoreLocale(storeLocale(config));
    if (locale !== DEFAULT_LOCALE) embedUrl += "&locale=" + encodeURIComponent(locale);
    // Tells the embed this widget hides its close button on tryiton:streaming, so End can take that corner.
    embedUrl += "&host_close=stream";

    ensureTryonStyles();

    var prevOverflow = document.body.style.overflow;

    var overlay = document.createElement("div");
    overlay.className = "tryiton-overlay";

    var modal = document.createElement("div");
    modal.className = "tryiton-modal";

    var closeBtn = document.createElement("button");
    closeBtn.className = "tryiton-close";
    closeBtn.setAttribute("aria-label", t("close", "Close"));
    closeBtn.innerHTML =
      '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="5" y1="5" x2="19" y2="19"/><line x1="19" y1="5" x2="5" y2="19"/></svg>';

    var iframe = document.createElement("iframe");
    iframe.className = "tryiton-iframe";
    iframe.src = embedUrl;
    // Cross-origin iframes need web-share/clipboard-write delegated or Share silently fails.
    iframe.allow = "camera; web-share; clipboard-write";
    iframe.title = t("frameTitle", "TryItOn Virtual Try-On");

    var loader = document.createElement("div");
    loader.className = "tryiton-loader";
    loader.innerHTML = '<div class="tryiton-spinner"></div>';
    // A cross-origin iframe reports no load failure, so a timeout is the signal that the embed never came up.
    var IFRAME_LOAD_TIMEOUT_MS = 20000;
    var loadTimer = setTimeout(function () {
      sendWidgetBeacon(config, "widget_error", { stage: "iframe", reason: "iframe_timeout" });
    }, IFRAME_LOAD_TIMEOUT_MS);
    iframe.addEventListener("load", function () {
      clearTimeout(loadTimer);
      loader.style.opacity = "0";
      setTimeout(function () {
        if (loader.parentNode) loader.parentNode.removeChild(loader);
      }, 250);
    });

    // Set by "tryiton:busy" while generating; closing then asks for confirmation.
    var busy = false;
    var embedOrigin = "";
    try {
      embedOrigin = new URL(config.embedUrl).origin;
    } catch (err) {
      embedOrigin = "";
    }
    // The close button must never stay hidden: a crashed embed can't post streaming:false, so the hidden state also
    // ends with live mode and after the longest session the backend allows (30 min) plus a margin.
    var STREAMING_WATCHDOG_MS = 31 * 60 * 1000;
    var streamingTimer = null;
    function setStreaming(active) {
      modal.classList.toggle("tryiton-modal--streaming", active);
      clearTimeout(streamingTimer);
      streamingTimer = active ? setTimeout(function () { setStreaming(false); }, STREAMING_WATCHDOG_MS) : null;
    }
    function onMessage(e) {
      // Fail closed if the embed origin is unknown.
      if (!embedOrigin || e.origin !== embedOrigin) return;
      if (!e.data) return;
      if (e.data.type === "tryiton:busy") busy = !!e.data.busy;
      else if (e.data.type === "tryiton:add-to-cart") addToCart();
      // Live camera try-on: landscape modal for 16:9 webcam video. Leaving live mode ends streaming too.
      else if (e.data.type === "tryiton:live") {
        modal.classList.toggle("tryiton-modal--live", !!e.data.active);
        if (!e.data.active) setStreaming(false);
      }
      // While the live stream runs, the embed's own End button sits where the close button is.
      else if (e.data.type === "tryiton:streaming") setStreaming(!!e.data.active);
    }
    window.addEventListener("message", onMessage);

    // The platform adapter does the actual add-to-cart.
    function addToCart() {
      doClose();
      sendWidgetBeacon(config, "widget_cart_from_tryon");
      try {
        platformAddToCart(config);
      } catch (err) {
        // The beacon is for us; the console is for the theme developer who has to fix the add-to-cart.
        console.error("[TryItOn] Add to cart failed.", err);
        sendWidgetBeacon(config, "widget_error", { stage: "cart", reason: "cart_failed" });
      }
    }

    function doClose() {
      clearTimeout(loadTimer);
      clearTimeout(streamingTimer);
      if (overlay.parentNode) document.body.removeChild(overlay);
      document.body.style.overflow = prevOverflow;
      document.removeEventListener("keydown", onKey);
      window.removeEventListener("message", onMessage);
    }
    function close() {
      if (busy) {
        showDiscardConfirm();
        return;
      }
      doClose();
    }
    function onKey(e) {
      if (e.key === "Escape") close();
    }

    var confirmEl = null;
    function showDiscardConfirm() {
      if (confirmEl) {
        confirmEl.style.display = "flex";
        return;
      }
      confirmEl = document.createElement("div");
      confirmEl.className = "tryiton-confirm";
      confirmEl.innerHTML =
        '<div class="tryiton-confirm-card">' +
        '<div class="tryiton-confirm-title">' + escapeHtml(t("discardTitle", "Discard your try-on?")) + '</div>' +
        '<div class="tryiton-confirm-text">' + escapeHtml(t("discardText", "It’s still generating. If you leave now, it’ll be discarded.")) + '</div>' +
        '<div class="tryiton-confirm-actions">' +
        '<button type="button" class="tryiton-confirm-keep">' + escapeHtml(t("keepWaiting", "Keep waiting")) + '</button>' +
        '<button type="button" class="tryiton-confirm-discard">' + escapeHtml(t("discard", "Discard")) + '</button>' +
        "</div></div>";
      confirmEl.querySelector(".tryiton-confirm-keep").addEventListener("click", function () {
        confirmEl.style.display = "none";
      });
      confirmEl.querySelector(".tryiton-confirm-discard").addEventListener("click", doClose);
      modal.appendChild(confirmEl);
    }

    closeBtn.addEventListener("click", close);
    overlay.addEventListener("click", function (e) {
      if (e.target === overlay) close();
    });

    modal.appendChild(closeBtn);
    modal.appendChild(iframe);
    modal.appendChild(loader);
    overlay.appendChild(modal);

    document.body.style.overflow = "hidden";
    document.addEventListener("keydown", onKey);
    document.body.appendChild(overlay);
  }

  function ensureTryonStyles() {
    if (document.getElementById("tryiton-styles")) return;
    var s = document.createElement("style");
    s.id = "tryiton-styles";
    s.textContent =
      ".tryiton-overlay{position:fixed;inset:0;background:rgba(0,0,0,0.65);z-index:999998;display:flex;align-items:center;justify-content:center;}" +
      ".tryiton-modal{position:relative;width:min(520px,92vw);height:min(760px,92vh);background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 24px 64px rgba(0,0,0,0.4);transition:width 0.25s ease,height 0.25s ease;}" +
      ".tryiton-modal.tryiton-modal--live{width:min(1100px,94vw);height:min(720px,90vh);background:#0d0c0a;}" +
      ".tryiton-modal--live .tryiton-close{top:12px;right:12px;width:36px;height:36px;border-radius:50%;color:#fff;background:rgba(0,0,0,0.4);}" +
      ".tryiton-modal--live .tryiton-close:hover{color:#fff;background:rgba(0,0,0,0.6);}" +
      ".tryiton-modal--live .tryiton-close svg{width:18px;height:18px;}" +
      ".tryiton-modal--streaming .tryiton-close{display:none;}" +
      ".tryiton-iframe{width:100%;height:100%;border:none;display:block;}" +
      ".tryiton-close{position:absolute;top:8px;right:10px;background:transparent;color:#2c333a;border:none;width:40px;height:40px;padding:0;cursor:pointer;z-index:10;display:flex;align-items:center;justify-content:center;transition:color 0.15s;}" +
      ".tryiton-close:hover{color:#000;}" +
      ".tryiton-loader{position:absolute;inset:0;z-index:5;display:flex;align-items:center;justify-content:center;background:#fff;transition:opacity 0.25s ease;}" +
      ".tryiton-spinner{width:32px;height:32px;border-radius:50%;border:3px solid #e5e7eb;border-top-color:#111;animation:tryiton-spin 0.7s linear infinite;}" +
      "@keyframes tryiton-spin{to{transform:rotate(360deg);}}" +
      ".tryiton-confirm{position:absolute;inset:0;z-index:20;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,0.45);padding:24px;}" +
      ".tryiton-confirm-card{background:#fff;border-radius:14px;padding:20px;max-width:300px;width:100%;box-shadow:0 16px 40px rgba(0,0,0,0.25);text-align:center;}" +
      ".tryiton-confirm-title{font-size:16px;font-weight:600;color:#111;margin-bottom:6px;}" +
      ".tryiton-confirm-text{font-size:13px;line-height:1.45;color:#6b7280;margin-bottom:16px;}" +
      ".tryiton-confirm-actions{display:flex;gap:8px;}" +
      ".tryiton-confirm-actions button{flex:1;border-radius:8px;padding:10px 12px;font-size:14px;font-weight:500;cursor:pointer;border:none;}" +
      ".tryiton-confirm-keep{background:#f3f4f6;color:#111;}" +
      ".tryiton-confirm-keep:hover{background:#e5e7eb;}" +
      ".tryiton-confirm-discard{background:#111;color:#fff;}" +
      ".tryiton-confirm-discard:hover{background:#333;}" +
      "@media (max-width:600px){.tryiton-overlay{align-items:stretch;justify-content:stretch;}.tryiton-modal,.tryiton-modal.tryiton-modal--live{width:100vw;height:100vh;height:100dvh;max-width:none;border-radius:0;}}";
    document.head.appendChild(s);
  }

  // Funnel beacon. No visitor id means no consent, so skip (matches the platform's cart and purchase events).
  // `extra` carries a stable {stage, reason} code for widget_error / {reason} for widget_unsupported. Codes are an allow-list
  // in the backend (constants/storefrontBeacons.js); never send free text or shopper data.
  function sendWidgetBeacon(config, type, extra) {
    if (!config.siteKey) return;
    var visitorId = getVisitorId();
    if (!visitorId) return;
    try {
      fetch(config.ingestUrl || INGEST_URL_FALLBACK, {
        method: "POST",
        headers: { "Content-Type": "application/json", Authorization: "Bearer " + config.siteKey },
        body: JSON.stringify({
          type: type,
          clientId: decodeURIComponent(visitorId),
          shop: window.location.host || null,
          productId: config.productId != null ? String(config.productId) : null,
          stage: extra && extra.stage ? extra.stage : undefined,
          reason: extra && extra.reason ? extra.reason : undefined,
        }),
        keepalive: true,
      }).catch(function () {});
    } catch (e) {
      /* best-effort: never break the storefront */
    }
  }
  function sendWidgetImpression(config) {
    sendWidgetBeacon(config, "widget_view");
  }
  function sendWidgetOpen(config) {
    sendWidgetBeacon(config, "widget_open");
  }
  // Only platforms without a native product-view event set config.trackProductView (WooCommerce; Shopify's web pixel
  // sends product_view itself). Sent once the button is on the page, so it counts product pages where the widget shows.
  function sendProductView(config) {
    if (config.trackProductView) sendWidgetBeacon(config, "product_view");
  }

  // Floating overlays live outside the block's container, so theme-editor re-renders must tear them down explicitly.
  var overlayInstances = {};
  function destroyOverlay(blockId) {
    var inst = overlayInstances[blockId];
    if (inst) {
      inst.destroy();
      delete overlayInstances[blockId];
    }
  }

  function init(config) {
    if (!config.siteKey) {
      console.warn("[TryItOn] Widget initialized without a site key. " + CONFIGURE_HINT);
    }

    destroyOverlay(config.blockId);

    if (config.displayMode === "floating") {
      mountOverlay(config);
      return;
    }

    var root = document.getElementById("tryiton-widget-" + config.blockId);
    if (!root) {
      sendWidgetBeacon(config, "widget_unsupported", { reason: "no_container" });
      return;
    }

    var wrapper = document.createElement("div");
    wrapper.className = "tryiton-wrapper";
    var align = ALIGN_MAP[config.buttonAlignment] || "flex-start";
    wrapper.style.cssText = "margin: 12px 0; display: flex; justify-content: " + align + ";";

    var btn = buildButton(config);
    btn.addEventListener("click", function () {
      openTryOnModal(config);
    });

    wrapper.appendChild(btn);
    root.appendChild(wrapper);
    sendProductView(config);

    // Count an impression only once the button scrolls into view.
    var impressionSent = false;
    var fireImpression = function () {
      if (impressionSent) return;
      impressionSent = true;
      sendWidgetImpression(config);
    };
    if (typeof IntersectionObserver === "function") {
      var io = new IntersectionObserver(function (entries) {
        for (var i = 0; i < entries.length; i++) {
          if (entries[i].isIntersecting) {
            io.disconnect();
            fireImpression();
            return;
          }
        }
      }, { threshold: 0.5 });
      io.observe(btn);
    } else {
      fireImpression();
    }
  }

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  // Floating mode: same styling, pinned to a corner of the product image. Blank text = icon-only badge.

  var OVERLAY_CORNER = {
    "top-left": "top: 12px; left: 12px;",
    "top-right": "top: 12px; right: 12px;",
    "bottom-left": "bottom: 12px; left: 12px;",
    "bottom-right": "bottom: 12px; right: 12px;",
  };

  function buildOverlayButton(config) {
    var btn = document.createElement("button");
    btn.className = "tryiton-overlay-btn";
    btn.type = "button";

    var bg = config.buttonPrimaryColor || "#053369";
    var fg = config.buttonTextColor || "#ffffff";
    var isOutline = config.buttonFill === "outline";
    var radius = CORNER_RADIUS_MAP[config.cornerRadius] || CORNER_RADIUS_MAP.medium;
    var fontSize = FONT_SIZE_MAP[config.buttonSize] || FONT_SIZE_MAP.medium;
    var corner = OVERLAY_CORNER[config.overlayPosition] || OVERLAY_CORNER["bottom-right"];
    var label = buttonLabel(config).trim();
    var hasLabel = label.length > 0;
    var iconHtml = buildIconHtml(config);

    btn.style.cssText = [
      "position: absolute",
      corner,
      "z-index: 6",
      "display: inline-flex",
      "align-items: center",
      "justify-content: center",
      "gap: 8px",
      "min-height: 40px",
      hasLabel ? "padding: 8px 14px" : "padding: 10px",
      // Outline gets a white fill so it stays legible over busy photos.
      "color: " + (isOutline ? bg : fg),
      "background-color: " + (isOutline ? "#ffffff" : bg),
      "border: " + (isOutline ? "1.5px solid " + bg : "none"),
      "border-radius: " + radius,
      "font-size: " + fontSize,
      "font-weight: " + (config.fontWeight || "500"),
      "line-height: 1",
      "box-shadow: 0 2px 10px rgba(0,0,0,0.28)",
      "cursor: pointer",
      "transition: opacity 0.15s ease",
    ].filter(Boolean).join("; ");

    if (hasLabel) {
      btn.innerHTML = iconHtml + "<span>" + escapeHtml(label) + "</span>";
    } else {
      btn.innerHTML = iconHtml || "<span>+</span>";
      btn.setAttribute("aria-label", t("tryItOn", "Try it on"));
    }

    btn.addEventListener("mouseover", function () { btn.style.opacity = "0.92"; });
    btn.addEventListener("mouseout", function () { btn.style.opacity = "1"; });
    // Stop the click from triggering the theme's image zoom/lightbox underneath.
    btn.addEventListener("click", function (e) { e.preventDefault(); e.stopPropagation(); openTryOnModal(config); });

    return btn;
  }

  function mountOverlay(config) {
    if (!config.siteKey) {
      console.warn("[TryItOn] Overlay enabled without a site key. " + CONFIGURE_HINT);
      return;
    }
    var btn = null;
    var anchoredImg = null;
    var impressionSent = false;
    var unsupportedTimer = null;
    // The poll gives up after ~3.6s, but the observer below may still place the button on a theme that renders media later.
    // A button placed within this grace period cancels the beacon, so slow themes aren't counted as unsupported.
    var UNSUPPORTED_GRACE_MS = 3000;

    // Anchored inside the image's container so it tracks resize/scroll for free.
    function place() {
      var img = findGarmentImageEl(config.imageSelector);
      if (!img || !img.parentElement) return false;
      if (img.clientWidth && img.clientWidth < 200) return false;
      // offsetParent catches a lightbox hiding the button's container.
      if (btn && img === anchoredImg && document.body.contains(btn) && btn.offsetParent !== null) return true;
      if (btn && btn.parentElement) btn.parentElement.removeChild(btn);
      var container = img.parentElement;
      if (window.getComputedStyle(container).position === "static") container.style.position = "relative";
      btn = buildOverlayButton(config);
      container.appendChild(btn);
      anchoredImg = img;
      if (unsupportedTimer) {
        clearTimeout(unsupportedTimer);
        unsupportedTimer = null;
      }
      if (!impressionSent) {
        sendProductView(config);
        impressionSent = true;
        sendWidgetImpression(config);
      }
      return true;
    }

    // Lazy themes render media late.
    var attempts = 0;
    var poll = setInterval(function () {
      attempts++;
      if (place() || attempts >= 12) {
        clearInterval(poll); // ~3.6s
        if (!btn && !unsupportedTimer) {
          unsupportedTimer = setTimeout(function () {
            if (!btn) sendWidgetBeacon(config, "widget_unsupported", { reason: "no_product_image" });
          }, UNSUPPORTED_GRACE_MS);
        }
      }
    }, 300);
    place();

    var debounce = null;
    function schedulePlace() {
      if (debounce) clearTimeout(debounce);
      debounce = setTimeout(function () {
        if (findGarmentImageEl(config.imageSelector) !== anchoredImg || !btn || !document.body.contains(btn) || btn.offsetParent === null) place();
      }, 150);
    }
    var observer = null;
    try {
      observer = new MutationObserver(function (muts) {
        for (var i = 0; i < muts.length; i++) {
          var added = muts[i].addedNodes;
          // Ignore our own insertions (feedback loop).
          if (added && added.length === 1 && added[0].className === "tryiton-overlay-btn") continue;
          schedulePlace();
          return;
        }
      });
      observer.observe(document.body, { subtree: true, childList: true, attributes: true, attributeFilter: ["src"] });
    } catch (e) { /* no MutationObserver → static placement only */ }

    overlayInstances[config.blockId] = {
      destroy: function () {
        clearInterval(poll);
        if (unsupportedTimer) clearTimeout(unsupportedTimer);
        if (debounce) clearTimeout(debounce);
        if (observer) observer.disconnect();
        if (btn && btn.parentElement) btn.parentElement.removeChild(btn);
        btn = null;
      },
    };
  }

  // iconHtml lets an admin preview (the WooCommerce plugin's Button page) draw the exact storefront icons.
  window.TryItOnWidget = {
    init: init,
    open: openTryOnModal,
    iconHtml: function (iconType, buttonSize) {
      return buildIconHtml({ iconType: iconType, buttonSize: buttonSize });
    },
  };

  // Drain configs queued before the script loaded.
  if (window.__tryitonConfigs && window.__tryitonConfigs.length) {
    window.__tryitonConfigs.forEach(function (cfg) {
      init(cfg);
    });
    window.__tryitonConfigs = [];
  }
})();
