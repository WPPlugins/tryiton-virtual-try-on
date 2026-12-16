/**
 * TryItOn admin screens: live button preview, colour pickers, category/subcategory pairs, the try-on image picker,
 * reveal groups (options shown only while their switch is on) and the save bar's unsaved-changes hint.
 * Plain JS (jQuery only where wp-color-picker and wp.media need it). No build step.
 */
(function ($) {
  "use strict";

  var data = window.tryitonAdmin || { categories: [], i18n: {} };
  var i18n = data.i18n || {};

  // Same maps as assets/js/tryiton-widget.js, so the preview matches the storefront.
  var RADIUS = { none: "0px", small: "4px", medium: "8px", large: "12px", pill: "9999px" };
  var PADDING = { small: "8px 16px", medium: "12px 22px", large: "16px 30px" };
  var FONT = { small: "13px", medium: "15px", large: "17px" };
  var ALIGN = { left: "flex-start", center: "center", right: "flex-end" };
  var CORNER = {
    "top-left": { top: "12px", left: "12px" },
    "top-right": { top: "12px", right: "12px" },
    "bottom-left": { bottom: "12px", left: "12px" },
    "bottom-right": { bottom: "12px", right: "12px" },
  };
  function field(key) {
    return document.querySelector('[name="tryiton_button[' + key + ']"]');
  }

  // Segmented choices are radio groups: read the checked one.
  function value(key) {
    var checked = document.querySelector('[name="tryiton_button[' + key + ']"]:checked');
    if (checked) return checked.value;
    var el = field(key);
    return el ? el.value : "";
  }

  function escapeHtml(str) {
    return String(str).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
  }

  // The storefront widget script is loaded on this screen too, so the preview uses the exact same icons.
  function iconHtml(type, size) {
    var widget = window.TryItOnWidget;
    return widget && typeof widget.iconHtml === "function" ? widget.iconHtml(type, size) : "";
  }

  function buttonCss(isFloating) {
    var bg = value("button_primary_color") || "#053369";
    var fg = value("button_text_color") || "#ffffff";
    var outline = value("button_fill") === "outline";
    var size = value("button_size") || "medium";
    return {
      display: !isFloating && value("button_style") === "full_width" ? "flex" : "inline-flex",
      width: !isFloating && value("button_style") === "full_width" ? "100%" : "auto",
      alignItems: "center",
      justifyContent: "center",
      gap: "8px",
      padding: isFloating ? "8px 14px" : PADDING[size] || PADDING.medium,
      fontSize: FONT[size] || FONT.medium,
      fontWeight: value("font_weight") || "500",
      color: outline ? bg : fg,
      background: outline ? (isFloating ? "#ffffff" : "transparent") : bg,
      border: outline ? "2px solid " + bg : "none",
      borderRadius: RADIUS[value("corner_radius")] || RADIUS.medium,
      cursor: "default",
    };
  }

  function el(tag, className) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    return node;
  }

  // A mock product page: image, title, price, add to cart, and the try-on button where the shopper would see it.
  function renderPreview() {
    var root = document.getElementById("tryiton-preview");
    if (!root) return;
    var isFloating = value("display_mode") === "floating";
    var text = value("button_text");
    var label = text || (isFloating ? "" : i18n.defaultText || "Try it on virtually");

    var btn = document.createElement("button");
    btn.type = "button";
    btn.tabIndex = -1;
    btn.innerHTML = iconHtml(value("icon_type"), value("button_size")) + (label ? "<span>" + escapeHtml(label) + "</span>" : "");
    if (!btn.innerHTML) btn.textContent = "+";
    $(btn).css(buttonCss(isFloating));

    var image = el("div", "tryiton-mock__image");
    var info = el("div", "tryiton-mock__info");
    info.appendChild(el("span", "tryiton-mock__line is-title"));
    info.appendChild(el("span", "tryiton-mock__line is-price"));
    info.appendChild(el("span", "tryiton-mock__line"));
    info.appendChild(el("span", "tryiton-mock__line is-short"));
    var cart = el("span", "tryiton-mock__cart");
    cart.textContent = i18n.addToCart || "Add to cart";
    info.appendChild(cart);

    if (isFloating) {
      btn.style.position = "absolute";
      $(btn).css(CORNER[value("overlay_position")] || CORNER["bottom-right"]);
      image.appendChild(btn);
    } else {
      var wrap = el("div", "tryiton-mock__button");
      wrap.style.justifyContent = ALIGN[value("button_alignment")] || "flex-start";
      wrap.appendChild(btn);
      info.appendChild(wrap);
    }

    var mock = el("div", "tryiton-mock");
    mock.appendChild(image);
    mock.appendChild(info);
    root.innerHTML = "";
    root.appendChild(mock);
    toggleModePanels(isFloating ? "floating" : "inline");
  }

  // Panels that only apply to one display mode, like the Liquid schema's visible_if.
  function toggleModePanels(mode) {
    var panels = document.querySelectorAll("[data-tryiton-only]");
    for (var i = 0; i < panels.length; i++) {
      var only = panels[i].getAttribute("data-tryiton-only");
      panels[i].hidden = !!only && only !== mode;
    }
  }

  function initStyleForm() {
    if (!document.getElementById("tryiton-preview")) return;
    $(".tryiton-color").wpColorPicker({
      // The picker sets the input from script, without an input event: redraw and recheck by hand.
      change: function () {
        setTimeout(function () {
          renderPreview();
          checkDirtyForms();
        }, 0);
      },
      clear: function () {
        setTimeout(function () {
          renderPreview();
          checkDirtyForms();
        }, 0);
      },
    });
    $(".tryiton-style-form").on("input change", "input, select", renderPreview);
    renderPreview();
  }

  function subsFor(category) {
    for (var i = 0; i < data.categories.length; i++) {
      if (data.categories[i].value === category) return data.categories[i].subs || [];
    }
    return [];
  }

  // Mirrors Fields::subcategory_options() in PHP.
  function fillSubcategories(categorySelect, subSelect) {
    var subs = subsFor(categorySelect.value);
    var current = subSelect.value;
    subSelect.innerHTML = "";
    if (subs.length) {
      var hasAuto = subs.some(function (s) {
        return s.value === "auto";
      });
      if (!hasAuto) subSelect.appendChild(new Option(i18n.auto || "Auto", ""));
      subs.forEach(function (s) {
        subSelect.appendChild(new Option(s.label, s.value));
      });
      subSelect.value = current;
      if (subSelect.value !== current) subSelect.selectedIndex = 0;
    }
    subSelect.style.display = subs.length ? "" : "none";
  }

  function initCategoryPairs() {
    var pairs = document.querySelectorAll(".tryiton-category-pair");
    Array.prototype.forEach.call(pairs, function (pair) {
      var cat = pair.querySelector("[data-tryiton-category]");
      var sub = pair.querySelector("[data-tryiton-subcategory]");
      if (!cat || !sub) return;
      cat.addEventListener("change", function () {
        fillSubcategories(cat, sub);
      });
      fillSubcategories(cat, sub);
    });
  }

  function initImagePicker() {
    var choose = document.getElementById("tryiton_image_choose");
    if (!choose || !window.wp || !wp.media) return;
    var input = document.getElementById("tryiton_image");
    var preview = document.getElementById("tryiton_image_preview");
    var remove = document.getElementById("tryiton_image_remove");
    var frame = null;

    choose.addEventListener("click", function (e) {
      e.preventDefault();
      if (!frame) {
        frame = wp.media({
          title: i18n.chooseImage || "Choose the try-on image",
          button: { text: i18n.useImage || "Use this image" },
          library: { type: "image" },
          multiple: false,
        });
        frame.on("select", function () {
          var att = frame.state().get("selection").first().toJSON();
          var size = att.sizes && (att.sizes.medium || att.sizes.thumbnail);
          input.value = att.id;
          preview.src = size ? size.url : att.url;
          preview.hidden = false;
          remove.hidden = false;
        });
      }
      frame.open();
    });

    remove.addEventListener("click", function (e) {
      e.preventDefault();
      input.value = "";
      preview.src = "";
      preview.hidden = true;
      remove.hidden = true;
    });
  }

  // Settings > Newsletter: only show the key fields of the chosen email service.
  function initNewsletterKeys() {
    var select = document.getElementById("tryiton_newsletter_provider");
    if (!select) return;
    var groups = document.querySelectorAll(".tryiton-nl-keys");
    function sync() {
      Array.prototype.forEach.call(groups, function (group) {
        group.hidden = group.getAttribute("data-provider") !== select.value;
      });
    }
    select.addEventListener("change", sync);
    sync();
  }

  // Groups shown only while their switch is on, or while their radio group has one value (Components::reveal_open).
  function initReveals() {
    var groups = document.querySelectorAll("[data-tryiton-reveal]");
    if (!groups.length) return;
    function isOpen(group) {
      var control = group.getAttribute("data-tryiton-reveal");
      var when = group.getAttribute("data-tryiton-reveal-when");
      if (when !== null) {
        var checked = document.querySelector('input[name="' + control + '"]:checked');
        return !!checked && checked.value === when;
      }
      var toggle = document.getElementById(control);
      return !!toggle && toggle.checked && !toggle.disabled;
    }
    function sync() {
      Array.prototype.forEach.call(groups, function (group) {
        group.hidden = !isOpen(group);
      });
    }
    document.addEventListener("change", sync);
    sync();
  }

  // While the form differs from how the page loaded, the save button turns into a floating bar (unsaved changes,
  // Discard, Save) and the browser asks before leaving. Compared by value, not by events: scripts (the colour picker)
  // change inputs on load, and undoing a change clears it.
  var dirtyForms = [];

  function checkDirtyForms() {
    dirtyForms.forEach(function (entry) {
      entry.dirty = !entry.submitting && $(entry.form).serialize() !== entry.initial;
      if (entry.bar) entry.bar.classList.toggle("is-dirty", entry.dirty);
      if (entry.status) entry.status.hidden = !entry.dirty;
      if (entry.discard) entry.discard.hidden = !entry.dirty;
    });
  }

  // Discard reloads the page: the server-rendered values are the saved ones, and reveals, the colour pickers and the
  // preview all start from them again.
  function discardChanges() {
    dirtyForms.forEach(function (entry) {
      entry.submitting = true;
      entry.dirty = false;
    });
    window.location.reload();
  }

  function initDirtyState() {
    var forms = document.querySelectorAll("form.tryiton-form");
    Array.prototype.forEach.call(forms, function (form) {
      var entry = {
        form: form,
        bar: form.querySelector("[data-tryiton-savebar]"),
        status: form.querySelector("[data-tryiton-dirty]"),
        discard: form.querySelector("[data-tryiton-discard]"),
        initial: $(form).serialize(),
        dirty: false,
      };
      dirtyForms.push(entry);
      if (entry.discard) entry.discard.addEventListener("click", discardChanges);
      form.addEventListener("input", checkDirtyForms);
      form.addEventListener("change", checkDirtyForms);
      form.addEventListener("submit", function () {
        entry.submitting = true;
        entry.dirty = false;
      });
    });
    if (!dirtyForms.length) return;
    window.addEventListener("beforeunload", function (e) {
      var isDirty = dirtyForms.some(function (entry) {
        return entry.dirty;
      });
      if (!isDirty) return;
      e.preventDefault();
      e.returnValue = "";
    });
  }

  $(function () {
    initStyleForm();
    initCategoryPairs();
    initImagePicker();
    initNewsletterKeys();
    initReveals();
    initDirtyState();
  });
})(jQuery);
