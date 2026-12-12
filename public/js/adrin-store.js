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

  async function addVariantToCart(variantId, name = "", price = 0, quantity = 1) {
    try {
      const res = await api(cfg.routes.cartAdd, "POST", { variant_id: Number(variantId), quantity: Math.max(1, Number(quantity || 1)) });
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
    const isRtl = cfg.locale === "ar";
    const cityVal = document.getElementById("codCity")?.value || "";
    let shipping = { city: cityVal || "Maroc", fee: 35, is_free: false, estimated_days: "24–72h" };
    try {
      shipping = await api(`${cfg.routes.shipping}?city=${encodeURIComponent(cityVal)}`);
    } catch {}

    const feeNum = Math.max(0, Number(shipping.fee ?? 0));
    const isFree = feeNum <= 0 || shipping.is_free === true;
    const days = shipping.estimated_days || "24–72h";

    const items = directItem ? [directItem] : cartSummary.items || [];
    const subtotal = directItem
      ? Number(directItem.price) * Number(directItem.quantity)
      : Number(cartSummary.after_discount ?? cartSummary.subtotal ?? 0);
    const grandTotal = subtotal + feeNum;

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
    document.getElementById("codSubtotal").textContent = formatMAD(subtotal);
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
          const qtyControl = directItem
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

  // PDP Interactive Gallery (Thumbs + Arrows + Touch Swipe + Counter + Variant Image Sync)
  const pdpThumbs = Array.from(document.querySelectorAll("[data-pdp-thumb]"));
  const pdpDots = Array.from(document.querySelectorAll("[data-pdp-dot]"));
  const pdpMainImg = document.getElementById("pdpMainImg");
  const pdpMainStage = document.getElementById("pdpMainStage");
  const pdpPhotoCounter = document.getElementById("pdpPhotoCounter");
  const pdpPhotoCaption = document.getElementById("pdpPhotoCaption");
  let pdpSlideIdx = 0;

  const setPdpSlide = (idx) => {
    if (!pdpThumbs.length || !pdpMainImg || !pdpMainStage) return;
    const target = ((idx % pdpThumbs.length) + pdpThumbs.length) % pdpThumbs.length;
    pdpSlideIdx = target;
    const btn = pdpThumbs[target];
    const src = btn.dataset.pdpThumb;

    pdpMainImg.classList.add("is-swapping");
    setTimeout(() => {
      pdpMainImg.src = src;
      pdpMainStage.dataset.zoomSrc = src;
      pdpMainImg.classList.remove("is-swapping");
    }, 90);

    pdpThumbs.forEach((t, i) => t.classList.toggle("active", i === target));
    pdpDots.forEach((d, i) => d.classList.toggle("active", i === target));
    if (pdpPhotoCounter) pdpPhotoCounter.textContent = `${target + 1} / ${pdpThumbs.length}`;
    if (pdpPhotoCaption && btn.dataset.pdpCaption) pdpPhotoCaption.textContent = btn.dataset.pdpCaption;
  };

  pdpThumbs.forEach((btn, i) => btn.addEventListener("click", () => setPdpSlide(i)));
  pdpDots.forEach((dot, i) => dot.addEventListener("click", () => setPdpSlide(i)));
  document.getElementById("pdpPrevPhoto")?.addEventListener("click", (e) => {
    e.stopPropagation();
    setPdpSlide(pdpSlideIdx - 1);
  });
  document.getElementById("pdpNextPhoto")?.addEventListener("click", (e) => {
    e.stopPropagation();
    setPdpSlide(pdpSlideIdx + 1);
  });

  if (pdpMainStage) {
    let pdpTouchX = 0;
    pdpMainStage.addEventListener("touchstart", (e) => {
      pdpTouchX = e.changedTouches[0]?.clientX || 0;
    }, { passive: true });
    pdpMainStage.addEventListener("touchend", (e) => {
      const dx = (e.changedTouches[0]?.clientX || 0) - pdpTouchX;
      if (Math.abs(dx) > 40 && pdpThumbs.length > 1) {
        const isRtl = cfg.locale === "ar";
        const dir = dx < 0 ? 1 : -1;
        setPdpSlide(pdpSlideIdx + (isRtl ? -dir : dir));
      }
    }, { passive: true });

    pdpMainStage.addEventListener("click", (e) => {
      if (e.target.closest(".pdp-stage-nav") || e.target.closest(".ql-nav")) return;
      document.getElementById("lightboxImg").src = e.currentTarget.dataset.zoomSrc;
      document.getElementById("lightboxOverlay").hidden = false;
    });
  }

  document.querySelectorAll("[data-pdp-variant]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const root = document.getElementById("pdpRoot");
      const allowPreorder = root?.dataset.allowPreorder === "1";
      const preorderNote = root?.dataset.preorderNote || "Confection atelier · Paiement à la livraison";
      const formattedPrice = root?.dataset.formattedPrice || "";
      const isRtl = cfg.locale === "ar";

      const vid = btn.dataset.pdpVariant;
      const colorLabel = btn.dataset.pdpColorLabel;
      const stock = Number(btn.dataset.pdpVariantStock || 0);
      const variantImg = btn.dataset.pdpVariantImage || "";
      const canBuy = stock > 0 || allowPreorder;

      if (variantImg) {
        if (pdpMainImg) pdpMainImg.src = variantImg;
        const mobileLead = document.getElementById("pdpMobileLeadImg");
        if (mobileLead) mobileLead.src = variantImg;
        if (pdpMainStage) pdpMainStage.dataset.zoomSrc = variantImg;
        const buyBtn = document.getElementById("pdpBuyNowBtn");
        if (buyBtn) buyBtn.dataset.productImage = variantImg;
      }

      document.querySelectorAll("[data-pdp-variant]").forEach((b) => b.classList.toggle("active", b === btn));
      const colorNameEl = document.getElementById("pdpColorName");
      if (colorNameEl) colorNameEl.textContent = colorLabel;
      const stickyColor = document.getElementById("stickyColorLabel");
      if (stickyColor) stickyColor.textContent = colorLabel;

      const qtyHint = document.getElementById("pdpVariantQtyHint");
      const stockTag = document.getElementById("pdpStockTag");
      const fomoBox = document.getElementById("pdpFomoBox");
      const fomoText = document.getElementById("pdpFomoText");
      const fomoTrack = document.getElementById("pdpFomoTrack");
      const fomoFill = document.getElementById("pdpFomoFill");
      const fomoDot = document.getElementById("pdpFomoDot");

      if (stock > 0) {
        if (qtyHint) qtyHint.textContent = isRtl ? `${stock} متوفرة` : `${stock} disponible(s)`;
        if (stockTag) {
          stockTag.textContent = stock <= 5
            ? (isRtl ? "إصدار محدود" : "Série limitée")
            : (isRtl ? "متوفر" : "Disponible");
        }
      } else if (allowPreorder) {
        if (qtyHint) qtyHint.textContent = isRtl ? "حجز مسبق" : "Réservation";
        if (stockTag) {
          stockTag.textContent = isRtl ? "حجز مسبق" : "Sur réservation";
        }
      } else {
        if (qtyHint) qtyHint.textContent = isRtl ? "نفدت" : "Épuisé";
        if (stockTag) {
          stockTag.textContent = isRtl ? "نفد المخزون" : "Épuisé";
        }
      }

      const buyBtn = document.getElementById("pdpBuyNowBtn");
      const addBtn = document.getElementById("pdpAddBagBtn");
      const stickyBtn = document.getElementById("stickyPdpBuyBtn");

      if (buyBtn) {
        buyBtn.dataset.selectedVariant = vid;
        buyBtn.disabled = !canBuy;
        buyBtn.textContent = stock > 0
          ? (isRtl ? "اطلبي الآن · الدفع عند الاستلام" : "Commander · Paiement à la livraison")
          : allowPreorder
            ? (isRtl ? "احجزي الآن · الدفع عند الاستلام" : "Réserver · Paiement à la livraison")
            : (isRtl ? "نفد المخزون" : "Rupture de stock");
      }
      if (addBtn) {
        addBtn.dataset.selectedVariant = vid;
        addBtn.disabled = !canBuy;
        addBtn.textContent = stock <= 0 && allowPreorder
          ? (isRtl ? "إضافة للحجز" : "Précommander")
          : (isRtl ? "أضيفي إلى الحقيبة" : "Ajouter au panier");
      }
      if (stickyBtn) {
        stickyBtn.disabled = !canBuy;
        stickyBtn.textContent = stock > 0
          ? (isRtl ? "اطلبي الآن" : "Commander")
          : allowPreorder
            ? (isRtl ? "احجزي الآن" : "Réserver")
            : (isRtl ? "نفد المخزون" : "Rupture");
      }
    });
  });

  // PDP Quantity Stepper + Direct Buy + Mobile Peek-Next Carousel + Moderated Reviews
  let pdpQty = 1;
  const syncPdpQtyUI = () => {
    const root = document.getElementById("pdpRoot");
    const unitPrice = Number(root?.dataset.unitPrice || document.getElementById("pdpBuyNowBtn")?.dataset.productPrice || 0);
    const totalFmt = formatMAD(unitPrice * pdpQty);
    const qtyValEl = document.getElementById("pdpQtyVal");
    const offerPriceEl = document.getElementById("pdpOfferPrice");
    const stickyPriceEl = document.getElementById("stickyPdpPrice");
    const buyBtn = document.getElementById("pdpBuyNowBtn");
    const isRtl = cfg.locale === "ar";

    if (qtyValEl) qtyValEl.textContent = String(pdpQty);
    if (offerPriceEl) offerPriceEl.textContent = totalFmt;
    if (stickyPriceEl) stickyPriceEl.textContent = totalFmt;
    if (buyBtn && !buyBtn.disabled) {
      const activeSwatch = document.querySelector("[data-pdp-variant].active");
      const stock = Number(activeSwatch?.dataset.pdpVariantStock ?? 1);
      const allowPre = root?.dataset.allowPreorder === "1";
      buyBtn.textContent = stock > 0
        ? (isRtl ? `اطلبي الآن · ${totalFmt}` : `Commander · ${totalFmt}`)
        : allowPre
          ? (isRtl ? `احجزي الآن · ${totalFmt}` : `Réserver · ${totalFmt}`)
          : (isRtl ? "نفد المخزون" : "Rupture de stock");
    }
  };

  document.getElementById("pdpQtyMinus")?.addEventListener("click", () => {
    pdpQty = Math.max(1, pdpQty - 1);
    syncPdpQtyUI();
  });
  document.getElementById("pdpQtyPlus")?.addEventListener("click", () => {
    pdpQty = Math.min(10, pdpQty + 1);
    syncPdpQtyUI();
  });

  // Desktop Editorial Stack Lightbox + Mobile 100% Full-Bleed Swipe Sync
  document.querySelectorAll("#pdpEditorialStack .ed-photo-tile").forEach((tile) => {
    tile.addEventListener("click", () => {
      const src = tile.dataset.zoomSrc || tile.querySelector("img")?.src;
      if (!src) return;
      document.getElementById("lightboxImg").src = src;
      document.getElementById("lightboxOverlay").hidden = false;
    });
  });

  const mobileTrack = document.getElementById("pdpMobileTrack");
  const mobileBars = Array.from(document.querySelectorAll("[data-slide-goto]"));
  const mobileCounter = document.getElementById("pdpMobileCounter");
  if (mobileTrack) {
    const slides = Array.from(mobileTrack.querySelectorAll(".ed-mobile-slide"));
    let scrollTick = null;

    const syncMobileSlideUI = (idx) => {
      mobileBars.forEach((b, i) => b.classList.toggle("active", i === idx));
      if (mobileCounter) mobileCounter.textContent = `${idx + 1} / ${slides.length}`;
    };

    mobileTrack.addEventListener("scroll", () => {
      clearTimeout(scrollTick);
      scrollTick = setTimeout(() => {
        if (!slides.length) return;
        const slideW = slides[0].offsetWidth || 1;
        const idx = Math.min(slides.length - 1, Math.max(0, Math.round(Math.abs(mobileTrack.scrollLeft) / slideW)));
        syncMobileSlideUI(idx);
      }, 50);
    }, { passive: true });

    mobileBars.forEach((btn) => {
      btn.addEventListener("click", () => {
        const idx = Number(btn.dataset.slideGoto || 0);
        const target = slides[idx];
        if (target) target.scrollIntoView({ behavior: "smooth", inline: "start", block: "nearest" });
        syncMobileSlideUI(idx);
      });
    });

    slides.forEach((s) => {
      s.addEventListener("click", () => {
        const src = s.dataset.zoomSrc || s.querySelector("img")?.src;
        if (!src) return;
        document.getElementById("lightboxImg").src = src;
        document.getElementById("lightboxOverlay").hidden = false;
      });
    });
  }

  // Moderated Customer Review Form (Published only after Admin Approval)
  const reviewForm = document.getElementById("pdpReviewForm");
  const toggleReviewBtn = document.getElementById("toggleReviewFormBtn");
  toggleReviewBtn?.addEventListener("click", () => {
    if (!reviewForm) return;
    reviewForm.hidden = !reviewForm.hidden;
    if (!reviewForm.hidden) {
      document.getElementById("reviewNameInput")?.focus();
    }
  });

  const starPicker = document.getElementById("reviewStarPicker");
  starPicker?.addEventListener("click", (e) => {
    const btn = e.target.closest("[data-star-val]");
    if (!btn) return;
    const val = Number(btn.dataset.starVal || 5);
    document.getElementById("reviewRatingInput").value = String(val);
    starPicker.querySelectorAll("[data-star-val]").forEach((s) => {
      s.classList.toggle("active", Number(s.dataset.starVal) <= val);
    });
  });

  reviewForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const root = document.getElementById("pdpRoot");
    const url = root?.dataset.reviewUrl;
    const fb = document.getElementById("reviewFormFeedback");
    const submitBtn = document.getElementById("reviewSubmitBtn");
    if (!url) return;

    fb.hidden = true;
    fb.className = "ql-rf-feedback";
    submitBtn.disabled = true;

    try {
      const res = await api(url, "POST", {
        customer_name: document.getElementById("reviewNameInput").value.trim(),
        city: document.getElementById("reviewCityInput").value.trim(),
        rating: Number(document.getElementById("reviewRatingInput").value || 5),
        comment: document.getElementById("reviewCommentInput").value.trim(),
        website: reviewForm.querySelector('input[name="website"]')?.value || ""
      });
      fb.textContent = res.message || "Merci pour votre avis !";
      fb.classList.add("is-success");
      fb.hidden = false;
      reviewForm.reset();
      document.getElementById("reviewRatingInput").value = "5";
      starPicker?.querySelectorAll("[data-star-val]").forEach((s) => s.classList.add("active"));
    } catch (err) {
      fb.textContent = err.message || "Erreur lors de l’envoi.";
      fb.classList.add("is-error");
      fb.hidden = false;
    } finally {
      submitBtn.disabled = false;
    }
  });

  const triggerPdpDirectBuy = () => {
    const btn = document.getElementById("pdpBuyNowBtn");
    if (!btn || btn.disabled) return;
    openCodModal({
      variant_id: Number(btn.dataset.selectedVariant),
      name: btn.dataset.productName,
      color: document.getElementById("pdpColorName")?.textContent || "",
      price: Number(btn.dataset.productPrice),
      image: btn.dataset.productImage || document.getElementById("pdpMainImg")?.src || "",
      quantity: pdpQty
    });
  };
  document.getElementById("pdpBuyNowBtn")?.addEventListener("click", triggerPdpDirectBuy);
  document.getElementById("stickyPdpBuyBtn")?.addEventListener("click", triggerPdpDirectBuy);
  document.getElementById("pdpAddBagBtn")?.addEventListener("click", (e) => {
    const buyBtn = document.getElementById("pdpBuyNowBtn");
    addVariantToCart(e.currentTarget.dataset.selectedVariant, buyBtn?.dataset.productName, buyBtn?.dataset.productPrice, pdpQty);
  });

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
