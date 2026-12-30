(() => {
  const root = document.querySelector(".adrin-home");
  if (!root) return;

  const reducedMotion = window.matchMedia?.("(prefers-reduced-motion: reduce)")?.matches === true;

  // 1. Progressive Section & Editorial Typography Reveals (with guaranteed viewport & bottom-scroll fallback)
  if (!reducedMotion && "IntersectionObserver" in window) {
    root.classList.add("bm-js-ready");

    const revealEls = Array.from(root.querySelectorAll(".bm-reveal, .bm-clip-reveal"));
    const revealVisible = () => {
      const vh = window.innerHeight || 900;
      for (const el of revealEls) {
        if (el.classList.contains("is-in")) continue;
        const rect = el.getBoundingClientRect();
        if (rect.top <= vh + 60 && rect.bottom >= -40) {
          el.classList.add("is-in");
        }
      }
    };

    const revealObs = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add("is-in");
            revealObs.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.01, rootMargin: "0px 0px 60px 0px" }
    );

    revealEls.forEach((el) => revealObs.observe(el));

    // Guarantee above-the-fold hero & scrolled elements always reveal cleanly
    requestAnimationFrame(() => {
      root.querySelectorAll(".bm-hero .bm-reveal, .bm-hero .bm-clip-reveal").forEach((el) => {
        el.classList.add("is-in");
      });
      revealVisible();
    });

    window.addEventListener("scroll", revealVisible, { passive: true });
  }

  // 2. Zero-LCP Deferred Hero Motion Loader (WebP motion or optional muted <video>)
  const motionImg = root.querySelector("img[data-bm-motion]");
  if (motionImg && !reducedMotion && navigator.connection?.saveData !== true) {
    const loadMotion = () => {
      const src = motionImg.getAttribute("data-bm-motion");
      if (!src) return;
      const pre = new Image();
      pre.decoding = "async";
      pre.onload = () => {
        motionImg.src = src;
        requestAnimationFrame(() => motionImg.classList.add("is-loaded"));
      };
      pre.src = src;
    };

    const schedule = () => {
      if ("requestIdleCallback" in window) {
        window.requestIdleCallback(loadMotion, { timeout: 1400 });
      } else {
        setTimeout(loadMotion, 300);
      }
    };

    if (document.readyState === "complete") {
      schedule();
    } else {
      window.addEventListener("load", schedule, { once: true });
    }
  }

  // 3. Kinetic Hero 3D Letter & Bag Parallax (Scroll + Smooth Desktop Pointer Tracking)
  const kHero = root.querySelector("#hero.bm-khero");
  if (kHero && !reducedMotion) {
    const kNodes = Array.from(kHero.querySelectorAll("[data-kdepth]"));
    let ptrX = 0;
    let ptrY = 0;
    let curX = 0;
    let curY = 0;
    let rafActive = false;

    const renderKinetic = () => {
      rafActive = false;
      curX += (ptrX - curX) * 0.08;
      curY += (ptrY - curY) * 0.08;

      const rect = kHero.getBoundingClientRect();
      const scrollRatio = Math.max(-0.5, Math.min(1.5, -rect.top / Math.max(1, rect.height)));

      for (const node of kNodes) {
        const depth = parseFloat(node.getAttribute("data-kdepth") || "0");
        const pGain = parseFloat(node.getAttribute("data-kpointer") || "0");
        const sy = scrollRatio * depth * 150;
        const px = curX * pGain;
        const py = curY * (pGain * 0.65);
        node.style.setProperty("--kx", `${px.toFixed(1)}px`);
        node.style.setProperty("--ky", `${(sy + py).toFixed(1)}px`);
      }

      if (Math.abs(ptrX - curX) > 0.002 || Math.abs(ptrY - curY) > 0.002) {
        rafActive = true;
        requestAnimationFrame(renderKinetic);
      }
    };

    const kickKinetic = () => {
      if (!rafActive) {
        rafActive = true;
        requestAnimationFrame(renderKinetic);
      }
    };

    window.addEventListener("scroll", kickKinetic, { passive: true });
    if (window.matchMedia?.("(pointer: fine)")?.matches) {
      kHero.addEventListener("mousemove", (e) => {
        const r = kHero.getBoundingClientRect();
        ptrX = ((e.clientX - r.left) / Math.max(1, r.width) - 0.5) * 2;
        ptrY = ((e.clientY - r.top) / Math.max(1, r.height) - 0.5) * 2;
        kickKinetic();
      });
      kHero.addEventListener("mouseleave", () => {
        ptrX = 0;
        ptrY = 0;
        kickKinetic();
      });
    }
    kickKinetic();
  }

  // 4. Controlled Subtle Parallax on Selected Editorial Plates (Desktop Only, rAF-throttled)
  if (!reducedMotion && window.innerWidth >= 1024) {
    const parallaxEls = Array.from(root.querySelectorAll("[data-bm-parallax]"));
    if (parallaxEls.length > 0) {
      let ticking = false;
      const updateParallax = () => {
        ticking = false;
        const vh = window.innerHeight || 900;
        for (const el of parallaxEls) {
          const rect = el.getBoundingClientRect();
          if (rect.bottom < -80 || rect.top > vh + 80) continue;
          const progress = (rect.top + rect.height / 2 - vh / 2) / vh;
          const shift = Math.max(-18, Math.min(18, progress * -26));
          el.style.transform = `translate3d(0, ${shift.toFixed(1)}px, 0) scale(1.06)`;
        }
      };

      window.addEventListener(
        "scroll",
        () => {
          if (!ticking) {
            ticking = true;
            requestAnimationFrame(updateParallax);
          }
        },
        { passive: true }
      );
      updateParallax();
    }
  }

  // 5. THE BLACK DROP — Mobile Touch-Swipe Indicator Sync (Native Scroll-Snap)
  root.querySelectorAll("[data-drop-card]").forEach((card) => {
    const track = card.querySelector("[data-drop-track]");
    const dots = Array.from(card.querySelectorAll("[data-drop-dot]"));
    if (!track || dots.length < 2) return;

    let swipeRaf = false;
    const syncDots = () => {
      swipeRaf = false;
      const w = track.clientWidth || 1;
      const idx = Math.round(track.scrollLeft / w);
      dots.forEach((d, i) => d.classList.toggle("is-active", i === idx));
    };

    track.addEventListener(
      "scroll",
      () => {
        if (!swipeRaf) {
          swipeRaf = true;
          requestAnimationFrame(syncDots);
        }
      },
      { passive: true }
    );
  });

  // 6. WORN IN MOTION — Lifestyle Mobile Peek Carousel Counter Sync
  const lifeTrack = root.querySelector("[data-life-track]");
  const lifeCounter = root.querySelector("[data-life-counter]");
  if (lifeTrack && lifeCounter) {
    const cards = Array.from(lifeTrack.children);
    const totalStr = String(cards.length).padStart(2, "0");
    let lifeRaf = false;

    const syncLifeCounter = () => {
      lifeRaf = false;
      if (cards.length === 0) return;
      const cardW = cards[0].getBoundingClientRect().width || 1;
      const idx = Math.max(0, Math.min(cards.length - 1, Math.round(lifeTrack.scrollLeft / cardW)));
      lifeCounter.textContent = `${String(idx + 1).padStart(2, "0")} / ${totalStr}`;
    };

    lifeTrack.addEventListener(
      "scroll",
      () => {
        if (!lifeRaf) {
          lifeRaf = true;
          requestAnimationFrame(syncLifeCounter);
        }
      },
      { passive: true }
    );
  }

  // 7. BRAND DNA — Interactive 3-Tab Material Switcher (Matte / Gloss / Volume)
  root.querySelectorAll("[data-dna-switcher]").forEach((section) => {
    const tabs = Array.from(section.querySelectorAll("[data-dna-tab]"));
    const slides = Array.from(section.querySelectorAll("[data-dna-slide]"));
    const caption = section.querySelector("[data-dna-caption]");
    if (tabs.length === 0 || slides.length === 0) return;

    const activate = (index) => {
      const safeIdx = ((index % tabs.length) + tabs.length) % tabs.length;
      tabs.forEach((tab, i) => {
        const active = i === safeIdx;
        tab.classList.toggle("is-active", active);
        tab.setAttribute("aria-selected", active ? "true" : "false");
        if (active && caption) {
          caption.textContent = tab.getAttribute("data-dna-code") || "";
        }
      });
      slides.forEach((slide, i) => {
        slide.classList.toggle("is-active", i === safeIdx);
      });
    };

    tabs.forEach((tab, idx) => {
      tab.addEventListener("click", () => activate(idx));
      tab.addEventListener("keydown", (e) => {
        if (e.key === "ArrowDown" || e.key === "ArrowRight") {
          e.preventDefault();
          const next = (idx + 1) % tabs.length;
          activate(next);
          tabs[next].focus();
        } else if (e.key === "ArrowUp" || e.key === "ArrowLeft") {
          e.preventDefault();
          const prev = (idx - 1 + tabs.length) % tabs.length;
          activate(prev);
          tabs[prev].focus();
        }
      });
    });
  });

  // 8. FULL-BLEED RISING CAMPAIGN — Smooth 60fps Scroll-Driven Ground Rise + Camera Pan
  const riseSections = Array.from(root.querySelectorAll("[data-bm-rise]"));
  if (riseSections.length > 0 && !reducedMotion) {
    let riseRaf = false;
    const easeOutCubic = (t) => 1 - Math.pow(1 - t, 3);

    const updateRise = () => {
      riseRaf = false;
      const vh = window.innerHeight || 900;
      for (const sec of riseSections) {
        const rect = sec.getBoundingClientRect();
        // Phase 1 (--rise): emerges upward out of the bottom ground & expands to 100vw as section enters
        const enterRaw = (vh - rect.top) / (vh * 0.85);
        const riseVal = easeOutCubic(Math.max(0, Math.min(1, enterRaw)));
        sec.style.setProperty("--rise", riseVal.toFixed(4));

        // Phase 2 (--pan): glides smoothly from top (faces) down across all 3 bags while scrolling through sticky runway
        const travel = Math.max(1, rect.height - vh);
        const panRaw = -rect.top / travel;
        const panVal = Math.max(0, Math.min(1, panRaw));
        sec.style.setProperty("--pan", panVal.toFixed(4));
      }
    };

    const kickRise = () => {
      if (!riseRaf) {
        riseRaf = true;
        requestAnimationFrame(updateRise);
      }
    };

    window.addEventListener("scroll", kickRise, { passive: true });
    window.addEventListener("resize", kickRise, { passive: true });
    updateRise();
  }
})();
