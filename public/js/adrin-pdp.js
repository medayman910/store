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
        const heroImg = document.getElementById("apdpHeroImg");
        const stageFrame = document.getElementById("apdpStageFrame");
        if (heroImg) heroImg.src = vImg;
        if (stageFrame) stageFrame.dataset.zoomSrc = vImg;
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
      duo: {
        enabled: duoEnabled,
        min_qty: duoMinQty,
        percent: duoPercent,
      },
    });
  };

  document.getElementById("apdpBuyBtn")?.addEventListener("click", openDirectCod);
  document.getElementById("apdpStickyCta")?.addEventListener("click", openDirectCod);
  document.getElementById("apdpAddBagBtn")?.addEventListener("click", () => {
    if (!selectedVariantId) return;
    store.addVariantToCart?.(selectedVariantId, root.dataset.productName || "", unitPrice, selectedQty);
  });

  // 4. Unified Interactive Cinema Gallery (Thumbs + Arrows + Touch Swipe + Lightbox)
  const openLightbox = (src) => {
    const img = document.getElementById("lightboxImg");
    const overlay = document.getElementById("lightboxOverlay");
    if (!img || !overlay || !src) return;
    img.src = src;
    overlay.hidden = false;
  };

  const heroImg = document.getElementById("apdpHeroImg");
  const stageFrame = document.getElementById("apdpStageFrame");
  const stageCounter = document.getElementById("apdpStageCounter");
  const stageCaption = document.getElementById("apdpStageCaption");
  const thumbBtns = Array.from(document.querySelectorAll("[data-apdp-slide]"));
  let currentSlide = 0;

  const goToSlide = (idx) => {
    if (!thumbBtns.length || !heroImg || !stageFrame) return;
    const target = ((idx % thumbBtns.length) + thumbBtns.length) % thumbBtns.length;
    currentSlide = target;
    const btn = thumbBtns[target];
    const nextSrc = btn.dataset.apdpSrc;

    heroImg.classList.add("is-fading");
    setTimeout(() => {
      heroImg.src = nextSrc;
      stageFrame.dataset.zoomSrc = nextSrc;
      heroImg.classList.remove("is-fading");
    }, 85);

    thumbBtns.forEach((b, i) => b.classList.toggle("active", i === target));
    if (stageCounter) {
      stageCounter.textContent = `${String(target + 1).padStart(2, "0")} / ${String(thumbBtns.length).padStart(2, "0")}`;
    }
    if (stageCaption && btn.dataset.apdpCaption) {
      stageCaption.textContent = btn.dataset.apdpCaption;
    }
  };

  thumbBtns.forEach((btn, i) => btn.addEventListener("click", () => goToSlide(i)));
  document.getElementById("apdpPrevBtn")?.addEventListener("click", (e) => {
    e.stopPropagation();
    goToSlide(currentSlide - 1);
  });
  document.getElementById("apdpNextBtn")?.addEventListener("click", (e) => {
    e.stopPropagation();
    goToSlide(currentSlide + 1);
  });

  if (stageFrame) {
    let touchStartX = 0;
    stageFrame.addEventListener("touchstart", (e) => {
      touchStartX = e.changedTouches[0]?.clientX || 0;
    }, { passive: true });
    stageFrame.addEventListener("touchend", (e) => {
      const dx = (e.changedTouches[0]?.clientX || 0) - touchStartX;
      if (Math.abs(dx) > 38 && thumbBtns.length > 1) {
        const step = dx < 0 ? 1 : -1;
        goToSlide(currentSlide + (isRtl ? -step : step));
      }
    }, { passive: true });

    stageFrame.addEventListener("click", (e) => {
      if (e.target.closest(".apdp-arrow")) return;
      openLightbox(stageFrame.dataset.zoomSrc || heroImg?.src);
    });
  }

  // Top Ribbon Duo Offer shortcut scrolls smoothly & selects 2-piece offer
  document.getElementById("apdpRibbonDuoBtn")?.addEventListener("click", () => {
    const duoCard = document.querySelector('[data-apdp-tier-qty="2"]');
    if (duoCard) {
      duoCard.click();
      duoCard.scrollIntoView({ behavior: "smooth", block: "center" });
    }
  });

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

  // 6. Related Products Horizontal Carousel Arrows (Desktop)
  const relTrack = document.getElementById("apdpRelTrack");
  const scrollRel = (dir) => {
    if (!relTrack) return;
    const card = relTrack.querySelector(".apdp-rel-card");
    const step = (card ? card.getBoundingClientRect().width + 20 : relTrack.clientWidth * 0.75) * dir;
    relTrack.scrollBy({ left: isRtl ? -step : step, behavior: "smooth" });
  };
  document.getElementById("apdpRelPrev")?.addEventListener("click", () => scrollRel(-1));
  document.getElementById("apdpRelNext")?.addEventListener("click", () => scrollRel(1));

  // 7. Packs & Offres Duo (Frequently Bought Together — One-Click COD Modal)
  document.querySelectorAll("[data-bundle-card]").forEach((card) => {
    card.querySelectorAll("[data-bundle-variant-select]").forEach((sel) => {
      sel.addEventListener("change", () => {
        const itemEl = sel.closest("[data-bundle-item]");
        const opt = sel.options[sel.selectedIndex];
        if (!itemEl || !opt) return;
        itemEl.dataset.variantId = sel.value;
        itemEl.dataset.colorName = opt.dataset.color || "";
        if (opt.dataset.price) itemEl.dataset.itemPrice = opt.dataset.price;
        if (opt.dataset.img) {
          itemEl.dataset.itemImage = opt.dataset.img;
          const img = itemEl.querySelector("[data-bundle-item-img]");
          if (img) img.src = opt.dataset.img;
        }
      });
    });

    card.querySelector("[data-bundle-buy]")?.addEventListener("click", () => {
      const bundleId = Number(card.dataset.bundleId || 0);
      const bundleName = card.dataset.bundleName || "Pack Duo";
      const bundlePrice = Number(card.dataset.bundlePrice || 0);
      const items = Array.from(card.querySelectorAll("[data-bundle-item]")).map((el) => ({
        variant_id: Number(el.dataset.variantId || 0),
        name: el.dataset.productName || "",
        color: el.dataset.colorName || "",
        price: Number(el.dataset.itemPrice || 0),
        image: el.dataset.itemImage || "",
        quantity: 1,
      })).filter((it) => it.variant_id > 0);

      if (!bundleId || items.length < 2) return;

      store.openCodModal?.({
        mode: "bundle",
        bundle_id: bundleId,
        bundle_name: bundleName,
        bundle_price: bundlePrice,
        items,
      });
    });
  });

  syncConversionUI();
})();
