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

  // 3. Controlled Subtle Parallax on Selected Editorial Plates (Desktop Only, rAF-throttled)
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
})();
