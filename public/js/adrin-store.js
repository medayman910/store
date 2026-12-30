(() => {
  const cfg = window.ADRIN_CONFIG || { routes: {}, csrf: "" };
  let cartSummary = { items: [], count: 0, subtotal: 0, discount_amount: 0, after_discount: 0 };
  let directItem = null;
  let shippingTimer = null;

  const HOTSPOTS = {
    handles: {
      label: "Anses ergonomiques",
      title: "Anses rembourrées confortables",
      desc: "Âme interne souple répartissant le poids sur l’épaule ou l’avant-bras même lorsque le cabas est chargé."
    },
    zipper: {
      label: "Fermeture zippée",
      title: "Fermeture zippée sécurisée",
      desc: "Zip métallique fluide ton champagne brossé protégeant l’ensemble du compartiment principal."
    },
    pockets: {
      label: "Poches intégrées",
      title: "Organisation intérieure intuitive",
      desc: "Deux poches plaquées à accès rapide et une poche zippée sécurisée pour téléphone, clés et essentiels."
    },
    capacity: {
      label: "Capacité 14\"",
      title: "Capacité jusqu’à 14 pouces",
      desc: "Volume intérieur calibré pour accueillir un ordinateur portable, un carnet et vos indispensables."
    },
    hardware: {
      label: "Bouclerie raffinée",
      title: "Finitions & pieds de protection",
      desc: "Bouclerie champagne brossé discrète et base renforcée préservant l’intégrité du sac."
    }
  };

  function formatMAD(val) {
    return `${Math.round(Number(val || 0)).toLocaleString("fr-FR")} MAD`;
  }

  function showToast(msg) {
    const stack = document.getElementById("toastStack");
    if (!stack) return;
    const el = document.createElement("div");
    el.className = "toast-msg";
    el.textContent = msg;
    stack.appendChild(el);
    setTimeout(() => el.remove(), 3000);
  }

  function readXsrfCookie() {
    try {
      const m = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
      return m ? decodeURIComponent(m[1]) : "";
    } catch {
      return "";
    }
  }

  async function refreshCsrfToken() {
    const csrfUrl = cfg.routes?.csrf || "/api/store/csrf";
    const res = await fetch(csrfUrl, {
      method: "GET",
      credentials: "same-origin",
      cache: "no-store",
      headers: { "Accept": "application/json" }
    });
    if (!res.ok) return "";
    const data = await res.json().catch(() => ({}));
    if (data && data.token) {
      cfg.csrf = data.token;
      const meta = document.querySelector('meta[name="csrf-token"]');
      if (meta) meta.setAttribute("content", data.token);
      return data.token;
    }
    return "";
  }

  // Silently renew CSRF when restored from mobile/Safari bfcache (Instagram/FB in-app browser)
  window.addEventListener("pageshow", (e) => {
    if (e.persisted) {
      refreshCsrfToken().catch(() => {});
    }
  });

  async function api(url, method = "GET", body = null, retried = false) {
    const xsrf = readXsrfCookie();
    const token = cfg.csrf || document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";
    const opts = {
      method,
      credentials: "same-origin",
      headers: {
        "Accept": "application/json",
        "X-Requested-With": "XMLHttpRequest",
        "X-CSRF-TOKEN": token
      }
    };
    if (xsrf) {
      opts.headers["X-XSRF-TOKEN"] = xsrf;
    }
    if (body !== null) {
      opts.headers["Content-Type"] = "application/json";
      opts.body = JSON.stringify(body);
    }
    const res = await fetch(url, opts);
    if (res.status === 419 && !retried) {
      const fresh = await refreshCsrfToken().catch(() => "");
      if (fresh) {
        return api(url, method, body, true);
      }
    }
    const json = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(json.message || "Erreur réseau");
    return json;
  }

  function renderBag(summary) {
    cartSummary = summary;
    const badge = document.getElementById("bagCount");
    if (badge) badge.textContent = summary.count || 0;

    const listEl = document.getElementById("bagItemsList");
    const footEl = document.getElementById("bagFooter");
    if (!listEl || !footEl) return;

    if (!summary.items || summary.items.length === 0) {
      listEl.innerHTML = `<p style="margin-block:auto;text-align:center;color:var(--espresso-soft);">Votre sélection ADRIN est vide.</p>`;
      footEl.hidden = true;
      return;
    }

    footEl.hidden = false;
    listEl.innerHTML = summary.items
      .map(
        (item) => `
      <div class="bag-item">
        <img src="${item.image}" alt="${item.name}" />
        <div>
          <div class="bag-item-top">
            <strong>${item.name}</strong>
            <button type="button" style="border:none;background:none;cursor:pointer;font-size:0.78rem;" data-rm-variant="${item.variant_id}">Retirer</button>
          </div>
          <div style="font-size:0.8rem;color:var(--espresso-soft);">${item.color}</div>
          <div class="bag-item-bottom">
            <div class="qty-box">
              <button type="button" data-qty-variant="${item.variant_id}" data-next-qty="${item.quantity - 1}">−</button>
              <span>${item.quantity}</span>
              <button type="button" data-qty-variant="${item.variant_id}" data-next-qty="${item.quantity + 1}">+</button>
            </div>
            <strong>${formatMAD(item.line_total)}</strong>
          </div>
        </div>
      </div>
    `
      )
      .join("");

    document.getElementById("bagSubtotal").textContent = formatMAD(summary.subtotal);
    const discRow = document.getElementById("bagDiscountRow");
    if (summary.discount_amount > 0) {
      discRow.hidden = false;
      document.getElementById("bagDiscount").textContent = `-${formatMAD(summary.discount_amount)}`;
    } else {
      discRow.hidden = true;
    }
  }

  async function loadCart() {
    if (!cfg.routes.cart) return;
    try {
      const summary = await api(cfg.routes.cart);
      renderBag(summary);
    } catch {}
  }

  function openBagDrawer() {
    document.getElementById("bagDrawer")?.classList.add("open");
    document.getElementById("drawerBackdrop").hidden = false;
  }

  function closeDrawers() {
    document.getElementById("bagDrawer")?.classList.remove("open");
    document.getElementById("mobileDrawer")?.classList.remove("open");
    const bd = document.getElementById("drawerBackdrop");
    if (bd) bd.hidden = true;
  }

  function makeEventId(prefix) {
    return `${prefix}_${Date.now()}_${Math.random().toString(36).slice(2, 9)}`;
  }

  async function addVariantToCart(variantId, name = "", price = 0, quantity = 1) {
    try {
      const evId = makeEventId("atc");
      const qty = Math.max(1, Number(quantity || 1));
      const res = await api(cfg.routes.cartAdd, "POST", { variant_id: Number(variantId), quantity: qty, event_id: evId });
      renderBag(res.summary);
      const bagBtn = document.getElementById("bagOpenBtn");
      if (bagBtn) {
        bagBtn.classList.remove("bag-bounce");
        void bagBtn.offsetWidth;
        bagBtn.classList.add("bag-bounce");
      }
      window.adrinTrack?.("AddToCart", { content_name: name, value: Number(price || 0) * qty }, evId);
      showToast(`${name || "Création ADRIN"} ajouté au panier`);
      openBagDrawer();
    } catch (e) {
      showToast(e.message);
    }
  }

  async function updateCodTotals() {
    const isRtl = cfg.locale === "ar";
    const cityVal = document.getElementById("codCity")?.value || "";
    let shipping = { city: cityVal || "Maroc", fee: 35, is_free: false, estimated_days: "24–72h" };
    try {
      shipping = await api(`${cfg.routes.shipping}?city=${encodeURIComponent(cityVal)}`);
    } catch {}

    const feeNum = Math.max(0, Number(shipping.fee ?? 0));
    const isFree = feeNum <= 0 || shipping.is_free === true;
    const days = shipping.estimated_days || "24–72h";

    const isBundleMode = directItem?.mode === "bundle" && Array.isArray(directItem.items);
    const items = isBundleMode
      ? directItem.items
      : (directItem ? [directItem] : cartSummary.items || []);
    const rawSubtotal = isBundleMode
      ? items.reduce((sum, it) => sum + Number(it.price || 0) * Number(it.quantity || 1), 0)
      : (directItem
          ? Number(directItem.price) * Number(directItem.quantity)
          : Number(cartSummary.subtotal ?? 0));
    const totalQty = isBundleMode
      ? items.reduce((sum, it) => sum + Number(it.quantity || 1), 0)
      : (directItem
          ? Number(directItem.quantity || 1)
          : Number(cartSummary.count ?? 0));
    const bundleCfg = directItem?.duo || { enabled: false, min_qty: 2, percent: 0 };
    const directDiscount = isBundleMode
      ? Math.max(0, Math.round((rawSubtotal - Number(directItem.bundle_price || rawSubtotal)) * 100) / 100)
      : ((directItem && bundleCfg.enabled && Number(bundleCfg.percent || 0) > 0 && totalQty >= Number(bundleCfg.min_qty || 2))
          ? Math.round(rawSubtotal * (Number(bundleCfg.percent) / 100) * 100) / 100
          : 0);
    const discountAmount = directItem ? directDiscount : Number(cartSummary.discount_amount ?? 0);
    const grandTotal = Math.max(0, rawSubtotal - discountAmount) + feeNum;

    const discRow = document.getElementById("codDiscountRow");
    const discLabel = document.getElementById("codDiscountLabel");
    const discVal = document.getElementById("codDiscountVal");
    if (discRow) {
      discRow.hidden = discountAmount <= 0;
      if (discVal) discVal.textContent = `-${formatMAD(discountAmount)}`;
      if (discLabel) {
        const pct = Number(bundleCfg.percent || 10);
        discLabel.textContent = isBundleMode
          ? (directItem.bundle_name || (isRtl ? "خصم الباك" : "Remise Pack Duo"))
          : (directItem
              ? (isRtl ? `خصم عرض قطعتين (−${pct}%)` : `Offre Duo (−${pct}%)`)
              : (isRtl ? "الخصم المطبّق" : "Remise appliquée"));
      }
    }

    const noticeEl = document.getElementById("codShippingNotice");
    const badgeEl = document.getElementById("codShippingBadge");
    const titleEl = document.getElementById("codShippingTitle");
    const hintEl = document.getElementById("codShippingHint");
    const iconEl = document.getElementById("codShippingIcon");
    const feeEl = document.getElementById("codShippingFee");

    noticeEl?.classList.toggle("is-free", isFree);
    badgeEl?.classList.toggle("is-free", isFree);
    feeEl?.classList.toggle("is-free-text", isFree);

    if (iconEl) {
      iconEl.innerHTML = isFree
        ? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M20 6 9 17l-5-5"/></svg>'
        : '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>';
    }
    if (titleEl) {
      titleEl.textContent = isFree
        ? (isRtl ? "التوصيل بالمجان مفعّل!" : "Livraison OFFERTE !")
        : (isRtl ? "التوصيل السريع داخل المغرب" : "Livraison rapide au Maroc");
    }
    if (hintEl) {
      hintEl.textContent = isFree
        ? (isRtl ? `توصيل مجاني إلى باب منزلك (${days})` : `Expédition offerte jusqu’à votre porte (${days})`)
        : (isRtl ? `توصيل إلى ${shipping.city || "المغرب"} خلال ${days}` : `Expédition vers ${shipping.city || "Maroc"} sous ${days}`);
    }
    if (badgeEl) {
      badgeEl.textContent = isFree ? (isRtl ? "مجاني" : "GRATUIT") : formatMAD(feeNum);
    }
    if (feeEl) {
      feeEl.textContent = isFree ? (isRtl ? "مجاني · 0 MAD" : "GRATUIT · 0 MAD") : formatMAD(feeNum);
    }

    document.getElementById("codCityLabel").textContent = shipping.city || "Maroc";
    document.getElementById("codSubtotal").textContent = formatMAD(rawSubtotal);
    document.getElementById("codTotal").textContent = formatMAD(grandTotal);

    const submitPriceEl = document.getElementById("codSubmitPrice");
    if (submitPriceEl) {
      submitPriceEl.textContent = `· ${formatMAD(grandTotal)}`;
    }

    const recapEl = document.getElementById("codRecapItems");
    if (recapEl) {
      recapEl.innerHTML = items
        .map((i) => {
          const lineTotal = i.line_total ?? Number(i.price) * Number(i.quantity);
          const thumbHtml = i.image
            ? `<img src="${i.image}" alt="${i.name}" class="cod-item-thumb" />`
            : "";
          const qtyControl = (directItem && !isBundleMode)
            ? `<div class="cod-qty-stepper">
                 <button type="button" data-cod-qty="-1" aria-label="Moins">−</button>
                 <span>${i.quantity}</span>
                 <button type="button" data-cod-qty="1" aria-label="Plus">+</button>
               </div>`
            : `<span class="cod-item-qty-pill">× ${i.quantity}</span>`;

          return `
            <div class="cod-item-card">
              ${thumbHtml}
              <div class="cod-item-meta">
                <strong>${i.name}</strong>
                ${i.color ? `<span class="cod-item-color">${i.color}</span>` : ""}
              </div>
              <div class="cod-item-right">
                ${qtyControl}
                <strong class="cod-item-price">${formatMAD(lineTotal)}</strong>
              </div>
            </div>
          `;
        })
        .join("");
    }
  }

  function openCodModal(directPayload = null) {
    directItem = directPayload;
    closeDrawers();
    document.getElementById("codErrorMsg").hidden = true;
    document.getElementById("codModal").hidden = false;
    updateCodTotals();
    const icEventId = makeEventId("ic");
    const icValue = directItem?.mode === "bundle"
      ? Number(directItem.bundle_price || 0)
      : (directItem ? Number(directItem.price) * Number(directItem.quantity || 1) : (cartSummary.subtotal || 0));
    api(cfg.routes.track, "POST", { event_type: "initiate_checkout", event_id: icEventId, value: icValue }).catch(() => {});
    window.adrinTrack?.("InitiateCheckout", { value: icValue }, icEventId);
  }

  // Sticky Header scroll
  const header = document.getElementById("siteHeader");
  const isTransparentMode = header?.dataset.transparentMode === "1";
  const syncHeader = () => {
    if (!header) return;
    const solid = !isTransparentMode || window.scrollY > 55;
    header.classList.toggle("solid", solid);
    header.classList.toggle("transparent", !solid);
  };
  window.addEventListener("scroll", syncHeader, { passive: true });
  syncHeader();

  // Cinematic Animated Fashion Campaign Hero Controller
  const cinemaSlides = document.querySelectorAll("#heroCinemaSlides [data-cinema-slide]");
  const chapterBtns = document.querySelectorAll("[data-cinema-goto]");
  const heroEl = document.getElementById("hero");
  if (cinemaSlides.length > 0 && heroEl) {
    let cur = 0;
    let cinemaTimer = null;
    let touchStartX = 0;

    const activateCinemaSlide = (nextIdx) => {
      const target = (nextIdx + cinemaSlides.length) % cinemaSlides.length;
      cur = target;

      cinemaSlides.forEach((slide, i) => {
        const active = i === cur;
        slide.classList.remove("is-active");
        slide.setAttribute("aria-hidden", active ? "false" : "true");
        if (active) {
          // Force reflow so Ken Burns + masked text animations replay cleanly
          void slide.offsetWidth;
          slide.classList.add("is-active");
        }
      });

      chapterBtns.forEach((btn, i) => {
        const active = i === cur;
        btn.classList.remove("is-active");
        btn.setAttribute("aria-selected", active ? "true" : "false");
        if (active) {
          void btn.offsetWidth;
          btn.classList.add("is-active");
        }
      });
    };

    const restartCinemaTimer = () => {
      clearInterval(cinemaTimer);
      cinemaTimer = setInterval(() => activateCinemaSlide(cur + 1), 6500);
    };

    chapterBtns.forEach((btn) => {
      btn.addEventListener("click", () => {
        activateCinemaSlide(Number(btn.dataset.cinemaGoto));
        restartCinemaTimer();
      });
    });

    document.getElementById("heroPrevBtn")?.addEventListener("click", () => {
      activateCinemaSlide(cur - 1);
      restartCinemaTimer();
    });
    document.getElementById("heroNextBtn")?.addEventListener("click", () => {
      activateCinemaSlide(cur + 1);
      restartCinemaTimer();
    });

    // Subtle desktop mouse parallax on campaign model photography
    heroEl.addEventListener("mousemove", (e) => {
      if (window.innerWidth < 960) return;
      const rect = heroEl.getBoundingClientRect();
      const nx = (e.clientX - rect.left) / rect.width - 0.5;
      const ny = (e.clientY - rect.top) / rect.height - 0.5;
      heroEl.style.setProperty("--px", `${(-nx * 14).toFixed(1)}px`);
      heroEl.style.setProperty("--py", `${(-ny * 10).toFixed(1)}px`);
    });
    heroEl.addEventListener("mouseleave", () => {
      heroEl.style.setProperty("--px", "0px");
      heroEl.style.setProperty("--py", "0px");
      restartCinemaTimer();
    });
    heroEl.addEventListener("mouseenter", () => clearInterval(cinemaTimer));

    // Mobile swipe support
    heroEl.addEventListener("touchstart", (e) => {
      touchStartX = e.changedTouches[0]?.clientX || 0;
    }, { passive: true });
    heroEl.addEventListener("touchend", (e) => {
      const dx = (e.changedTouches[0]?.clientX || 0) - touchStartX;
      if (Math.abs(dx) > 45) {
        activateCinemaSlide(dx < 0 ? cur + 1 : cur - 1);
        restartCinemaTimer();
      }
    }, { passive: true });

    restartCinemaTimer();
  }

  // Zero-LCP Deferred Hero Motion Loader (fetches GIF only AFTER window load & respects Save-Data / Reduced Motion)
  const deferredMotionEls = document.querySelectorAll("img[data-deferred-motion]");
  if (deferredMotionEls.length > 0) {
    const startDeferredMotion = () => {
      const reducedMotion = window.matchMedia?.("(prefers-reduced-motion: reduce)")?.matches;
      const saveData = navigator.connection?.saveData === true;
      if (reducedMotion || saveData) return;

      deferredMotionEls.forEach((el) => {
        const src = el.dataset.deferredMotion;
        if (!src) return;
        const preloader = new Image();
        preloader.decoding = "async";
        preloader.onload = () => {
          el.src = src;
          requestAnimationFrame(() => el.classList.add("is-loaded"));
        };
        preloader.src = src;
      });
    };

    const scheduleMotion = () => {
      if ("requestIdleCallback" in window) {
        window.requestIdleCallback(startDeferredMotion, { timeout: 1200 });
      } else {
        setTimeout(startDeferredMotion, 250);
      }
    };

    if (document.readyState === "complete") {
      scheduleMotion();
    } else {
      window.addEventListener("load", scheduleMotion, { once: true });
    }
  }

  // Hotspots on Home
  const renderHotspot = (key) => {
    const panel = document.getElementById("hotspotDetailPanel");
    const pills = document.getElementById("hotspotPills");
    if (!panel || !pills || !HOTSPOTS[key]) return;
    panel.innerHTML = `<h4>${HOTSPOTS[key].title}</h4><p>${HOTSPOTS[key].desc}</p>`;
    document.querySelectorAll("[data-hotspot]").forEach((d) => d.classList.toggle("active", d.dataset.hotspot === key));
    pills.innerHTML = Object.entries(HOTSPOTS)
      .map(([k, v]) => `<button type="button" class="hs-pill ${k === key ? "active" : ""}" data-hs-pill="${k}">${v.label}</button>`)
      .join("");
  };
  renderHotspot("handles");
  document.querySelectorAll("[data-hotspot]").forEach((d) => d.addEventListener("click", () => renderHotspot(d.dataset.hotspot)));
  document.getElementById("hotspotPills")?.addEventListener("click", (e) => {
    const p = e.target.closest("[data-hs-pill]");
    if (p) renderHotspot(p.dataset.hsPill);
  });

  // Home quick line tabs
  document.getElementById("homeQuickTabs")?.addEventListener("click", (e) => {
    const tab = e.target.closest("[data-home-line]");
    if (!tab) return;
    const line = tab.dataset.homeLine;
    document.querySelectorAll("[data-home-line]").forEach((t) => t.classList.toggle("active", t === tab));
    document.querySelectorAll("#homeSignatureGrid [data-line]").forEach((card) => {
      card.style.display = line === "all" || card.dataset.line === line ? "" : "none";
    });
  });

  // Shared storefront API for page-specific scripts (e.g. adrin-pdp.js)
  window.ADRIN_STORE = { cfg, api, formatMAD, showToast, openCodModal, addVariantToCart };


  // Delegated clicks for product cards & bag drawer
  document.body.addEventListener("click", async (e) => {
    const swatch = e.target.closest("[data-card-variant]");
    if (swatch) {
      const card = swatch.closest("[data-product-card]");
      const allowPreorder = card?.dataset.allowPreorder === "1";
      const vStock = Number(swatch.dataset.variantStock || 0);
      const isRtl = cfg.locale === "ar";
      card.querySelectorAll("[data-card-variant]").forEach((s) => s.classList.toggle("active", s === swatch));
      const addBtn = card.querySelector("[data-add-variant]");
      if (addBtn) {
        addBtn.dataset.addVariant = swatch.dataset.cardVariant;
        addBtn.disabled = vStock <= 0 && !allowPreorder;
        addBtn.textContent = vStock > 0
          ? (isRtl ? "+ أضيفي للسلة" : "+ Panier")
          : allowPreorder
            ? (isRtl ? "احجزي الآن" : "Réserver")
            : (isRtl ? "نفد المخزون" : "Rupture de stock");
      }
      return;
    }

    const addCardBtn = e.target.closest("[data-add-variant]");
    if (addCardBtn) {
      addVariantToCart(addCardBtn.dataset.addVariant, addCardBtn.dataset.productName, addCardBtn.dataset.productPrice);
      return;
    }

    const qtyBtn = e.target.closest("[data-qty-variant]");
    if (qtyBtn) {
      const res = await api(cfg.routes.cartUpdate, "POST", {
        variant_id: Number(qtyBtn.dataset.qtyVariant),
        quantity: Number(qtyBtn.dataset.nextQty)
      });
      renderBag(res.summary);
      return;
    }

    const rmBtn = e.target.closest("[data-rm-variant]");
    if (rmBtn) {
      const res = await api(cfg.routes.cartRemove, "POST", { variant_id: Number(rmBtn.dataset.rmVariant) });
      renderBag(res.summary);
    }
  });

  // Bag, Mobile Drawer, Promo & COD Modal events
  document.getElementById("bagOpenBtn")?.addEventListener("click", openBagDrawer);
  document.getElementById("bagCloseBtn")?.addEventListener("click", closeDrawers);
  document.getElementById("drawerBackdrop")?.addEventListener("click", closeDrawers);
  document.getElementById("mobileNavBtn")?.addEventListener("click", () => {
    document.getElementById("mobileDrawer")?.classList.add("open");
    document.getElementById("drawerBackdrop").hidden = false;
  });
  document.getElementById("mobileDrawerClose")?.addEventListener("click", closeDrawers);
  document.getElementById("openCodCheckoutBtn")?.addEventListener("click", () => openCodModal(null));
  document.getElementById("codCloseBtn")?.addEventListener("click", () => (document.getElementById("codModal").hidden = true));
  document.getElementById("codModal")?.addEventListener("click", (e) => {
    if (e.target.id === "codModal") document.getElementById("codModal").hidden = true;
  });
  document.getElementById("codNotesToggle")?.addEventListener("click", () => {
    const wrap = document.getElementById("codNotesWrap");
    const btn = document.getElementById("codNotesToggle");
    if (!wrap) return;
    wrap.hidden = false;
    if (btn) btn.hidden = true;
    document.getElementById("codNotes")?.focus();
  });
  document.getElementById("codRecapItems")?.addEventListener("click", (e) => {
    const qBtn = e.target.closest("[data-cod-qty]");
    if (!qBtn || !directItem) return;
    const delta = Number(qBtn.dataset.codQty || 0);
    directItem.quantity = Math.max(1, Math.min(10, Number(directItem.quantity || 1) + delta));
    updateCodTotals();
  });
  document.getElementById("lightboxCloseBtn")?.addEventListener("click", () => (document.getElementById("lightboxOverlay").hidden = true));

  document.getElementById("bagPromoBtn")?.addEventListener("click", async () => {
    const code = document.getElementById("bagPromoInput")?.value || "";
    try {
      const res = await api(cfg.routes.cartPromo, "POST", { code });
      renderBag(res.summary);
      if (res.message) showToast(res.message);
    } catch (e) {
      showToast(e.message);
    }
  });

  let draftTimer = null;
  let lastDraftSignature = "";
  let codFormSubmitted = false;

  function collectDraftPayload() {
    const phone = document.getElementById("codPhone")?.value?.trim() || "";
    const digits = phone.replace(/[^0-9]/g, "");
    if (digits.length < 8 || codFormSubmitted) return null;

    const payload = {
      customer_name: document.getElementById("codName")?.value?.trim() || "",
      customer_phone: phone,
      city: document.getElementById("codCity")?.value?.trim() || "",
      address: document.getElementById("codAddress")?.value?.trim() || "",
      notes: document.getElementById("codNotes")?.value?.trim() || "",
      source_url: window.location.href
    };
    if (directItem?.mode === "bundle" && Array.isArray(directItem.items)) {
      payload.bundle_id = directItem.bundle_id;
      payload.bundle_variant_ids = directItem.items.map((it) => it.variant_id);
    } else if (directItem) {
      payload.direct_variant_id = directItem.variant_id;
      payload.direct_quantity = directItem.quantity || 1;
    }
    return payload;
  }

  function flushCheckoutDraft() {
    if (!cfg.routes.checkoutDraft) return;
    const payload = collectDraftPayload();
    if (!payload) return;
    const sig = JSON.stringify(payload);
    if (sig === lastDraftSignature) return;
    lastDraftSignature = sig;
    api(cfg.routes.checkoutDraft, "POST", payload).catch(() => {});
  }

  function scheduleCheckoutDraft(immediate = false) {
    clearTimeout(draftTimer);
    if (immediate) {
      flushCheckoutDraft();
      return;
    }
    draftTimer = setTimeout(flushCheckoutDraft, 900);
  }

  ["codName", "codPhone", "codCity", "codAddress", "codNotes"].forEach((id) => {
    const el = document.getElementById(id);
    if (!el) return;
    el.addEventListener("input", () => scheduleCheckoutDraft(false));
    el.addEventListener("blur", () => scheduleCheckoutDraft(true));
  });

  document.getElementById("codCity")?.addEventListener("input", () => {
    clearTimeout(shippingTimer);
    shippingTimer = setTimeout(updateCodTotals, 180);
  });

  document.getElementById("codForm")?.addEventListener("submit", async (e) => {
    e.preventDefault();
    clearTimeout(draftTimer);
    codFormSubmitted = true;
    const errEl = document.getElementById("codErrorMsg");
    const submitBtn = document.getElementById("codSubmitBtn");
    errEl.hidden = true;
    submitBtn.disabled = true;

    try {
      const payload = {
        customer_name: document.getElementById("codName").value.trim(),
        customer_phone: document.getElementById("codPhone").value.trim(),
        city: document.getElementById("codCity").value.trim(),
        address: document.getElementById("codAddress").value.trim(),
        notes: document.getElementById("codNotes").value.trim()
      };
      if (directItem?.mode === "bundle" && Array.isArray(directItem.items)) {
        payload.bundle_id = directItem.bundle_id;
        payload.bundle_variant_ids = directItem.items.map((it) => it.variant_id);
      } else if (directItem) {
        payload.direct_variant_id = directItem.variant_id;
        payload.direct_quantity = directItem.quantity;
      }

      const res = await api(cfg.routes.checkoutCod, "POST", payload);
      if (res.redirect_url) {
        window.location.href = res.redirect_url;
      }
    } catch (err) {
      codFormSubmitted = false;
      errEl.textContent = err.message;
      errEl.hidden = false;
      submitBtn.disabled = false;
    }
  });

  // Search Modal
  const searchModal = document.getElementById("searchModal");
  const searchInput = document.getElementById("globalSearchInput");
  const searchResults = document.getElementById("globalSearchResults");
  const runSearch = async (q = "") => {
    try {
      const data = await api(`${cfg.routes.search}?q=${encodeURIComponent(q)}`);
      searchResults.innerHTML = (data.results || [])
        .map(
          (p) => `
        <a href="${p.url}" class="search-row">
          <img src="${p.image}" alt="${p.name}" />
          <div style="flex:1;"><strong>${p.name}</strong><div style="font-size:0.8rem;color:var(--espresso-soft);">${p.subtitle || ""}</div></div>
          <span>${formatMAD(p.price)}</span>
        </a>`
        )
        .join("");
    } catch {}
  };
  document.getElementById("searchOpenBtn")?.addEventListener("click", () => {
    searchModal.hidden = false;
    searchInput.value = "";
    runSearch("");
    setTimeout(() => searchInput.focus(), 40);
  });
  searchInput?.addEventListener("input", (e) => runSearch(e.target.value));
  document.getElementById("searchCloseBtn")?.addEventListener("click", () => (searchModal.hidden = true));

  // Scroll Reveal Observer
  const obs = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add("is-visible");
          obs.unobserve(entry.target);
        }
      });
    },
    { threshold: 0.1 }
  );
  document.querySelectorAll(".reveal-block").forEach((el) => obs.observe(el));

  // Esc key closes overlays
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
      closeDrawers();
      document.getElementById("codModal").hidden = true;
      document.getElementById("searchModal").hidden = true;
      document.getElementById("lightboxOverlay").hidden = true;
    }
  });

  loadCart();
})();
