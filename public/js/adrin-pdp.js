(() => {
  const root = document.getElementById("pdpRoot");
  if (!root) return;

  const store = window.ADRIN_STORE || {};
  const cfg = store.cfg || window.ADRIN_CONFIG || { locale: "fr", routes: {} };
  const isRtl = cfg.locale === "ar";
  const formatMAD = store.formatMAD || ((v) => `${Math.round(Number(v || 0)).toLocaleString("fr-FR")} MAD`);

  const unitPrice = Number(root.dataset.unitPrice || 0);
  const allowPreorder = root.dataset.allowPreorder === "1";
  const duoEnabled = root.dataset.duoEnabled === "1";
  const duoMinQty = Math.max(2, Number(root.dataset.duoMinQty || 2));
  const duoPercent = Number(root.dataset.duoPercent || 10);

  let selectedQty = 1;
  let selectedVariantId = Number(root.dataset.defaultVariant || 0);
  let selectedColorLabel = root.dataset.defaultColor || "";
  let selectedStock = Number(root.dataset.defaultStock || 0);
  let selectedImage = root.dataset.defaultImage || "";

  const computeTotals = (qty) => {
    const raw = unitPrice * qty;
    const hasDuo = duoEnabled && qty >= duoMinQty && duoPercent > 0;
    const discount = hasDuo ? Math.round(raw * (duoPercent / 100) * 100) / 100 : 0;
    return { raw, discount, final: Math.max(0, raw - discount), hasDuo };
  };

  const syncConversionUI = () => {
    const canBuy = selectedStock > 0 || allowPreorder;
    const totals = computeTotals(selectedQty);
    const finalFmt = formatMAD(totals.final);

    // Sync color label & sticky meta
    const colorLabelEl = document.getElementById("apdpColorName");
    if (colorLabelEl) colorLabelEl.textContent = selectedColorLabel;
    const stickyColorEl = document.getElementById("apdpStickyColor");
    if (stickyColorEl) stickyColorEl.textContent = selectedColorLabel;

    // Sync scarcity pill
    const scarcityPill = document.getElementById("apdpScarcityPill");
    const scarcityText = document.getElementById("apdpScarcityText");
    if (scarcityPill && scarcityText) {
      scarcityPill.classList.toggle("is-out", !canBuy);
      if (selectedStock > 0 && selectedStock <= 5) {
        scarcityText.textContent = isRtl
          ? `بقيت ${selectedStock} قطع فقط بهذا اللون`
          : `Dernières pièces · ${selectedStock} restante(s)`;
      } else if (selectedStock > 5) {
        scarcityText.textContent = isRtl
          ? `إصدار محدود · ${selectedStock} قطعة متوفرة`
          : `Édition atelier · ${selectedStock} disponible(s)`;
      } else if (allowPreorder) {
        scarcityText.textContent = isRtl ? "متاح للحجز المسبق" : "Ouvert sur réservation";
      } else {
        scarcityText.textContent = isRtl ? "نفد المخزون" : "Rupture de stock";
      }
    }

    // Sync primary CTA
    const buyBtn = document.getElementById("apdpBuyBtn");
    const buyLabel = document.getElementById("apdpBuyLabel");
    const buyPrice = document.getElementById("apdpBuyPrice");
    if (buyBtn) {
      buyBtn.disabled = !canBuy || !selectedVariantId;
    }
    if (buyLabel) {
      if (!canBuy) {
        buyLabel.textContent = isRtl ? "نفد المخزون" : "Rupture de stock";
      } else if (selectedStock <= 0 && allowPreorder) {
        buyLabel.textContent = isRtl ? "احجزي الآن · الدفع عند الاستلام" : "Réserver · Paiement à la livraison";
      } else {
        buyLabel.textContent = isRtl ? "اطلبي الآن · الدفع عند الاستلام" : "Commander · Paiement à la livraison";
      }
    }
    if (buyPrice) {
      buyPrice.textContent = canBuy ? `${finalFmt} →` : "";
    }

    // Sync add-to-bag
    const bagBtn = document.getElementById("apdpAddBagBtn");
    if (bagBtn) {
      bagBtn.disabled = !canBuy || !selectedVariantId;
    }

    // Sync sticky mobile bar
    const stickyPrice = document.getElementById("apdpStickyPriceVal");
    const stickySave = document.getElementById("apdpStickySave");
    const stickyCta = document.getElementById("apdpStickyCta");
    if (stickyPrice) stickyPrice.textContent = finalFmt;
    if (stickySave) stickySave.hidden = !totals.hasDuo;
    if (stickyCta) {
      stickyCta.disabled = !canBuy || !selectedVariantId;
      stickyCta.textContent = !canBuy
        ? (isRtl ? "نفد المخزون" : "Épuisé")
        : selectedStock <= 0 && allowPreorder
          ? (isRtl ? "احجزي الآن" : "Réserver")
          : (isRtl ? "اطلبي الآن ←" : "Commander →");
    }
  };

  // 1. Color Swatch Selection
  document.querySelectorAll("[data-apdp-variant]").forEach((btn) => {
    btn.addEventListener("click", () => {
      document.querySelectorAll("[data-apdp-variant]").forEach((b) => b.classList.toggle("active", b === btn));
      selectedVariantId = Number(btn.dataset.apdpVariant || 0);
      selectedColorLabel = btn.dataset.apdpColor || "";
      selectedStock = Number(btn.dataset.apdpStock || 0);
      const vImg = btn.dataset.apdpImage || "";
      if (vImg) {
        selectedImage = vImg;
        const heroDesktop = document.getElementById("apdpHeroDesktopImg");
        const heroMobile = document.getElementById("apdpHeroMobileImg");
        if (heroDesktop) heroDesktop.src = vImg;
        if (heroMobile) heroMobile.src = vImg;
      }
      syncConversionUI();
    });
  });

  // 2. Duo Offer Tier Selection (1 piece vs 2 pieces -10%)
  document.querySelectorAll("[data-apdp-tier-qty]").forEach((card) => {
    card.addEventListener("click", () => {
      document.querySelectorAll("[data-apdp-tier-qty]").forEach((c) => c.classList.toggle("active", c === card));
      selectedQty = Math.max(1, Number(card.dataset.apdpTierQty || 1));
      syncConversionUI();
    });
  });

  // 3. Direct COD Checkout & Add to Bag
  const openDirectCod = () => {
    if (!selectedVariantId || (selectedStock <= 0 && !allowPreorder)) return;
    store.openCodModal?.({
      variant_id: selectedVariantId,
      name: root.dataset.productName || "",
      color: selectedColorLabel,
      price: unitPrice,
      image: selectedImage,
      quantity: selectedQty,
    });
  };

  document.getElementById("apdpBuyBtn")?.addEventListener("click", openDirectCod);
  document.getElementById("apdpStickyCta")?.addEventListener("click", openDirectCod);
  document.getElementById("apdpAddBagBtn")?.addEventListener("click", () => {
    if (!selectedVariantId) return;
    store.addVariantToCart?.(selectedVariantId, root.dataset.productName || "", unitPrice, selectedQty);
  });

  // 4. Desktop Lookbook Lightbox & Mobile Full-Bleed Swipe Sync
  const openLightbox = (src) => {
    const img = document.getElementById("lightboxImg");
    const overlay = document.getElementById("lightboxOverlay");
    if (!img || !overlay || !src) return;
    img.src = src;
    overlay.hidden = false;
  };

  document.querySelectorAll("#apdpDesktopGallery .apdp-plate").forEach((plate) => {
    plate.addEventListener("click", () => openLightbox(plate.dataset.zoomSrc || plate.querySelector("img")?.src));
  });

  const mTrack = document.getElementById("apdpMobileTrack");
  const mBars = Array.from(document.querySelectorAll("[data-apdp-goto]"));
  const mCounter = document.getElementById("apdpMobileCounter");
  if (mTrack) {
    const slides = Array.from(mTrack.querySelectorAll(".apdp-mslide"));
    let tick = null;

    const syncSlide = (idx) => {
      mBars.forEach((b, i) => b.classList.toggle("active", i === idx));
      if (mCounter) mCounter.textContent = `${String(idx + 1).padStart(2, "0")} / ${String(slides.length).padStart(2, "0")}`;
    };

    mTrack.addEventListener("scroll", () => {
      clearTimeout(tick);
      tick = setTimeout(() => {
        if (!slides.length) return;
        const w = slides[0].offsetWidth || 1;
        const idx = Math.min(slides.length - 1, Math.max(0, Math.round(Math.abs(mTrack.scrollLeft) / w)));
        syncSlide(idx);
      }, 45);
    }, { passive: true });

    mBars.forEach((bar) => {
      bar.addEventListener("click", () => {
        const idx = Number(bar.dataset.apdpGoto || 0);
        slides[idx]?.scrollIntoView({ behavior: "smooth", inline: "start", block: "nearest" });
        syncSlide(idx);
      });
    });

    slides.forEach((s) => {
      s.addEventListener("click", () => openLightbox(s.dataset.zoomSrc || s.querySelector("img")?.src));
    });
  }

  // 5. Moderated Customer Review Submission (Admin Approval Required)
  const reviewForm = document.getElementById("apdpReviewForm");
  document.getElementById("apdpToggleReviewBtn")?.addEventListener("click", () => {
    if (!reviewForm) return;
    reviewForm.hidden = !reviewForm.hidden;
    if (!reviewForm.hidden) document.getElementById("apdpRevName")?.focus();
  });

  const starPicker = document.getElementById("apdpStarPicker");
  starPicker?.addEventListener("click", (e) => {
    const btn = e.target.closest("[data-star]");
    if (!btn) return;
    const val = Number(btn.dataset.star || 5);
    document.getElementById("apdpRevRating").value = String(val);
    starPicker.querySelectorAll("[data-star]").forEach((s) => s.classList.toggle("active", Number(s.dataset.star) <= val));
  });

  reviewForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const url = root.dataset.reviewUrl;
    const fb = document.getElementById("apdpRevFeedback");
    const submitBtn = document.getElementById("apdpRevSubmit");
    if (!url || !store.api) return;

    fb.hidden = true;
    fb.className = "apdp-rf-feedback";
    submitBtn.disabled = true;

    try {
      const res = await store.api(url, "POST", {
        customer_name: document.getElementById("apdpRevName").value.trim(),
        city: document.getElementById("apdpRevCity").value.trim(),
        rating: Number(document.getElementById("apdpRevRating").value || 5),
        comment: document.getElementById("apdpRevComment").value.trim(),
        website: reviewForm.querySelector('input[name="website"]')?.value || "",
      });
      fb.textContent = res.message || (isRtl ? "شكراً! تم استلام تقييمكِ." : "Merci ! Votre avis a été enregistré.");
      fb.classList.add("is-success");
      fb.hidden = false;
      reviewForm.reset();
      document.getElementById("apdpRevRating").value = "5";
      starPicker?.querySelectorAll("[data-star]").forEach((s) => s.classList.add("active"));
    } catch (err) {
      fb.textContent = err.message || "Erreur lors de l’envoi.";
      fb.classList.add("is-error");
      fb.hidden = false;
    } finally {
      submitBtn.disabled = false;
    }
  });

  syncConversionUI();
})();
