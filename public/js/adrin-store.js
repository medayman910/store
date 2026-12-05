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

  async function api(url, method = "GET", body = null) {
    const opts = {
      method,
      headers: {
        "Accept": "application/json",
        "X-CSRF-TOKEN": cfg.csrf
      }
    };
    if (body !== null) {
      opts.headers["Content-Type"] = "application/json";
      opts.body = JSON.stringify(body);
    }
    const res = await fetch(url, opts);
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

  async function addVariantToCart(variantId, name = "", price = 0) {
    try {
      const res = await api(cfg.routes.cartAdd, "POST", { variant_id: Number(variantId), quantity: 1 });
      renderBag(res.summary);
      const bagBtn = document.getElementById("bagOpenBtn");
      if (bagBtn) {
        bagBtn.classList.remove("bag-bounce");
        void bagBtn.offsetWidth;
        bagBtn.classList.add("bag-bounce");
      }
      window.adrinTrack?.("AddToCart", { content_name: name, value: Number(price || 0) });
      showToast(`${name || "Création ADRIN"} ajouté au panier`);
      openBagDrawer();
    } catch (e) {
      showToast(e.message);
    }
  }

  async function updateCodTotals() {
    const cityVal = document.getElementById("codCity")?.value || "";
    let shipping = { city: cityVal || "Maroc", fee: 35 };
    try {
      shipping = await api(`${cfg.routes.shipping}?city=${encodeURIComponent(cityVal)}`);
    } catch {}

    const items = directItem ? [directItem] : cartSummary.items || [];
    const subtotal = directItem
      ? Number(directItem.price) * Number(directItem.quantity)
      : Number(cartSummary.after_discount ?? cartSummary.subtotal ?? 0);

    document.getElementById("codCityLabel").textContent = shipping.city || "Maroc";
    document.getElementById("codShippingBadge").textContent = formatMAD(shipping.fee);
    document.getElementById("codShippingFee").textContent = formatMAD(shipping.fee);
    document.getElementById("codSubtotal").textContent = formatMAD(subtotal);
    document.getElementById("codTotal").textContent = formatMAD(subtotal + Number(shipping.fee));
    document.getElementById("codRecapItems").innerHTML = items
      .map(
        (i) =>
          `<div class="recap-line"><span>${i.name}${i.color ? " · " + i.color : ""} × ${i.quantity}</span><span>${formatMAD(
            i.line_total ?? i.price * i.quantity
          )}</span></div>`
      )
      .join("");
  }

  function openCodModal(directPayload = null) {
    directItem = directPayload;
    closeDrawers();
    document.getElementById("codErrorMsg").hidden = true;
    document.getElementById("codModal").hidden = false;
    updateCodTotals();
    api(cfg.routes.track, "POST", { event_type: "initiate_checkout" }).catch(() => {});
    window.adrinTrack?.("InitiateCheckout", {
      value: directItem ? directItem.price : cartSummary.subtotal || 0
    });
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

  // Multi-Slide Hero
  const slides = document.querySelectorAll("#heroSlides .hero-slide");
  const slideBtns = document.querySelectorAll("#heroSlideControls [data-go-slide]");
  if (slides.length > 1) {
    let idx = 0;
    let timer = null;
    const go = (next) => {
      idx = (next + slides.length) % slides.length;
      slides.forEach((s, i) => s.classList.toggle("active", i === idx));
      slideBtns.forEach((b, i) => {
        b.classList.remove("active");
        if (i === idx) {
          void b.offsetWidth;
          b.classList.add("active");
        }
      });
    };
    const start = () => {
      clearInterval(timer);
      timer = setInterval(() => go(idx + 1), 5500);
    };
    slideBtns.forEach((b) => b.addEventListener("click", () => { go(Number(b.dataset.goSlide)); start(); }));
    start();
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

  // PDP Gallery & Color Selection
  document.querySelectorAll("[data-pdp-thumb]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const src = btn.dataset.pdpThumb;
      document.getElementById("pdpMainImg").src = src;
      document.getElementById("pdpMainStage").dataset.zoomSrc = src;
      document.querySelectorAll("[data-pdp-thumb]").forEach((t) => t.classList.toggle("active", t === btn));
    });
  });
  document.getElementById("pdpMainStage")?.addEventListener("click", (e) => {
    document.getElementById("lightboxImg").src = e.currentTarget.dataset.zoomSrc;
    document.getElementById("lightboxOverlay").hidden = false;
  });
  document.querySelectorAll("[data-pdp-variant]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const vid = btn.dataset.pdpVariant;
      const colorLabel = btn.dataset.pdpColorLabel;
      const stock = Number(btn.dataset.pdpVariantStock || 0);
      document.querySelectorAll("[data-pdp-variant]").forEach((b) => b.classList.toggle("active", b === btn));
      document.getElementById("pdpColorName").textContent = colorLabel;
      const buyBtn = document.getElementById("pdpBuyNowBtn");
      const addBtn = document.getElementById("pdpAddBagBtn");
      if (buyBtn) { buyBtn.dataset.selectedVariant = vid; buyBtn.disabled = stock <= 0; }
      if (addBtn) { addBtn.dataset.selectedVariant = vid; addBtn.disabled = stock <= 0; }
    });
  });

  const triggerPdpDirectBuy = () => {
    const btn = document.getElementById("pdpBuyNowBtn");
    if (!btn || btn.disabled) return;
    openCodModal({
      variant_id: Number(btn.dataset.selectedVariant),
      name: btn.dataset.productName,
      color: document.getElementById("pdpColorName")?.textContent || "",
      price: Number(btn.dataset.productPrice),
      quantity: 1
    });
  };
  document.getElementById("pdpBuyNowBtn")?.addEventListener("click", triggerPdpDirectBuy);
  document.getElementById("stickyPdpBuyBtn")?.addEventListener("click", triggerPdpDirectBuy);
  document.getElementById("pdpAddBagBtn")?.addEventListener("click", (e) => {
    const buyBtn = document.getElementById("pdpBuyNowBtn");
    addVariantToCart(e.currentTarget.dataset.selectedVariant, buyBtn?.dataset.productName, buyBtn?.dataset.productPrice);
  });

  // Delegated clicks for product cards & bag drawer
  document.body.addEventListener("click", async (e) => {
    const swatch = e.target.closest("[data-card-variant]");
    if (swatch) {
      const card = swatch.closest("[data-product-card]");
      card.querySelectorAll("[data-card-variant]").forEach((s) => s.classList.toggle("active", s === swatch));
      const addBtn = card.querySelector("[data-add-variant]");
      if (addBtn) {
        addBtn.dataset.addVariant = swatch.dataset.cardVariant;
        addBtn.disabled = Number(swatch.dataset.variantStock || 0) <= 0;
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

  document.getElementById("codCity")?.addEventListener("input", () => {
    clearTimeout(shippingTimer);
    shippingTimer = setTimeout(updateCodTotals, 180);
  });

  document.getElementById("codForm")?.addEventListener("submit", async (e) => {
    e.preventDefault();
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
      if (directItem) {
        payload.direct_variant_id = directItem.variant_id;
        payload.direct_quantity = directItem.quantity;
      }

      const res = await api(cfg.routes.checkoutCod, "POST", payload);
      if (res.redirect_url) {
        window.location.href = res.redirect_url;
      }
    } catch (err) {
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
