const ADRIN_PRODUCTS = [
  {
    id: 1,
    slug: "classic-puffy-tote",
    line: "Classic",
    name: "Le Cabas Classic",
    subtitle: "Matelassage horizontal sculptural",
    price: 1490,
    isNew: true,
    inStock: true,
    stockLabel: "En stock · Expédié sous 24h",
    images: [
      "assets/images/adrin-classic.jpg",
      "assets/images/adrin-hero.jpg",
      "assets/images/adrin-atelier.jpg"
    ],
    colors: [
      { name: "Taupe", hex: "#B6A18D" },
      { name: "Espresso", hex: "#30231F" },
      { name: "Noir Charbon", hex: "#20201E" }
    ],
    description:
      "L’expression fondatrice d’ADRIN. Un cabas matelassé aux lignes horizontales rythmées, conçu pour conserver sa tenue architecturale tout en offrant un toucher souple et aérien.",
    dimensions: "38 × 28 × 14 cm · Poids : 640 g",
    materials: "Matière technique souple effet cuir grainé mat, rembourrage haute résilience, doublure sergé coton sable.",
    interior: "Compartiment matelassé ordinateur 14\", poche zippée sécurisée, deux poches plaquées téléphone et clés.",
    functionalDetails: "Fermeture zippée intégrale, anses ergonomiques rembourrées, pieds de protection en métal champagne brossé.",
    care: "Nettoyer délicatement avec un chiffon doux légèrement humide. Ranger dans son pochon ADRIN à l’abri de l’humidité.",
    story:
      "Chaque ligne du modèle Classic est calibrée dans notre atelier marocain afin d’équilibrer le gonflant du volume et la netteté du profil."
  },
  {
    id: 2,
    slug: "wave-soft-tote",
    line: "Wave",
    name: "Le Cabas Wave",
    subtitle: "Matelassage courbé organique",
    price: 1390,
    isNew: true,
    inStock: true,
    stockLabel: "En stock · Quantité limitée",
    images: [
      "assets/images/adrin-wave.jpg",
      "assets/images/adrin-pillow.jpg",
      "assets/images/adrin-hero.jpg"
    ],
    colors: [
      { name: "Taupe", hex: "#B6A18D" },
      { name: "Sable", hex: "#D8C8B7" },
      { name: "Espresso", hex: "#30231F" }
    ],
    description:
      "Inspiré par le mouvement fluide des dunes et des drapés, le cabas Wave adoucit l’architecture du sac du quotidien par des surpiqûres ondoyantes.",
    dimensions: "36 × 26 × 13 cm · Poids : 580 g",
    materials: "Cuir souple pleine fleur sélectionné, mousse mémoire souple, bouclerie doré champagne mat.",
    interior: "Grand volume principal zippé, poche intérieure zippée, mousqueton porte-clés intégré.",
    functionalDetails: "Bandoulière amovible réglable, fermeture aimantée dissimulée sous zip de sécurité.",
    care: "Éviter l’exposition prolongée aux sources de chaleur directe. Nourrir annuellement avec un baume neutre.",
    story:
      "Les courbes du modèle Wave nécessitent un piquage manuel guidé à faible vitesse pour préserver la continuité de chaque onde."
  },
  {
    id: 3,
    slug: "pillow-volume-tote",
    line: "Pillow",
    name: "Le Cabas Pillow",
    subtitle: "Grands volumes géométriques",
    price: 1550,
    isNew: false,
    inStock: true,
    stockLabel: "En stock",
    images: [
      "assets/images/adrin-pillow.jpg",
      "assets/images/adrin-classic.jpg",
      "assets/images/adrin-sculpt.jpg"
    ],
    colors: [
      { name: "Sable", hex: "#D8C8B7" },
      { name: "Ivoire", hex: "#F5F0E8" },
      { name: "Espresso", hex: "#30231F" }
    ],
    description:
      "Des caissons géométriques généreux qui célèbrent la douceur tactile. Le cabas Pillow offre un volume généreux sans jamais paraître rigide.",
    dimensions: "40 × 30 × 15 cm · Poids : 690 g",
    materials: "Suédine veloutée & empiècements lisses structurés, doublure satinée ton sur ton.",
    interior: "Séparateur central souple, compartiment tablette/ordinateur 15\", poche secrète zippée.",
    functionalDetails: "Cordon de serrage architectural ou porté ouvert, base renforcée stable.",
    care: "Brosser la suédine à sec avec une brosse crêpe douce. Protéger avec un spray imperméabilisant incolore.",
    story:
      "Pensé comme un coussin architectural portable, Pillow explore le contraste entre la base stable et la souplesse supérieure."
  },
  {
    id: 4,
    slug: "sculpt-fold-tote",
    line: "Sculpt",
    name: "Le Cabas Sculpt",
    subtitle: "Plis architecturaux & surface minimaliste",
    price: 1650,
    isNew: true,
    inStock: false,
    stockLabel: "Prochainement · Atelier en cours",
    images: [
      "assets/images/adrin-sculpt.jpg",
      "assets/images/adrin-atelier.jpg",
      "assets/images/adrin-hero.jpg"
    ],
    colors: [
      { name: "Ivoire", hex: "#F5F0E8" },
      { name: "Sable", hex: "#D8C8B7" },
      { name: "Noir Charbon", hex: "#20201E" }
    ],
    description:
      "Une silhouette épurée définie par des plis latéraux sculptés et une surface matelassée continue, signature de notre approche minimaliste.",
    dimensions: "34 × 25 × 12 cm · Poids : 560 g",
    materials: "Matière satinée structurée et cuir lisse, fermoir architectural laiton brossé champagne.",
    interior: "Organisation en trois zones, porte-cartes intégré et poche passeport zippée.",
    functionalDetails: "Poignée supérieure sculptée, passant pour bandoulière discrète, fermoir verrouillable.",
    care: "Essuyer avec un tissu microfibre sec après usage. Conserver rembourré de papier de soie.",
    story:
      "Sculpt est notre pièce la plus épurée : aucune surpiqûre apparente en façade, tout le travail réside dans le pli interne."
  }
];

const HOTSPOTS = {
  handles: {
    label: "Anses ergonomiques",
    title: "Anses rembourrées confortables",
    desc: "Âme interne souple répartissant le poids sur l’épaule ou l’avant-bras même lorsque le cabas est chargé."
  },
  zipper: {
    label: "Fermeture zippée",
    title: "Fermeture zippée sécurisée",
    desc: "Zip métallique fluide ton champagne brossé protégeant l’ensemble du compartiment principal lors de vos déplacements."
  },
  pockets: {
    label: "Poches intégrées",
    title: "Organisation intérieure intuitive",
    desc: "Deux poches plaquées à accès rapide et une poche zippée sécurisée pour garder téléphone, clés et essentiels ordonnés."
  },
  capacity: {
    label: "Capacité quotidienne",
    title: "Capacité jusqu’à 14 pouces",
    desc: "Volume intérieur calibré pour accueillir un ordinateur portable, un carnet, une trousse et vos indispensables de journée."
  },
  hardware: {
    label: "Bouclerie raffinée",
    title: "Finitions & pieds de protection",
    desc: "Bouclerie champagne brossé discrète et base renforcée préservant l’intégrité du sac au contact des surfaces."
  }
};

const I18N = {
  fr: {
    ann_1: "Livraison partout au Maroc",
    ann_2: "Paiement à la livraison",
    ann_3: "Designed & Crafted in Morocco",
    ann_4: "Expédition 24–72h · Atelier Marocain",
    nav_collections: "Collections",
    nav_new: "Nouveautés",
    nav_atelier: "Notre Atelier",
    nav_home: "Accueil",
    nav_tracking: "Suivi de commande",
    hero_kicker: "Maison Indépendante · Maroc",
    hero_title_main: "L’élégance",
    hero_title_italic: "en volume.",
    hero_lead: "Des lignes sculpturales. Des volumes maîtrisés. Une élégance pensée pour votre quotidien.",
    hero_cta: "Découvrir la collection",
    hero_secondary: "Notre Atelier",
    hero_trust_1: "✦ Paiement à la livraison",
    hero_trust_2: "✦ Expédition 24–72h Maroc",
    hero_trust_3: "✦ Atelier Marocain",
    intro_h2_a: "Le volume devient",
    intro_h2_b: "signature.",
    intro_body:
      "ADRIN réinvente le cabas contemporain à travers un matelassage architectural et des proportions souples. Chaque silhouette allie présence sculpturale, légèreté tactile et organisation intérieure pensée pour accompagner le rythme urbain sans effort.",
    pillar_1_t: "Minimalisme Sculptural",
    pillar_1_d: "Courbes pures, sans ornementation superflue.",
    pillar_2_t: "Savoir-faire Marocain",
    pillar_2_d: "Développé et façonné dans notre atelier.",
    sig_title: "La Collection Signature",
    view_all_pieces: "Voir toute la collection",
    vol_title_a: "L’art du volume",
    vol_title_b: "maîtrisé.",
    vol_lead: "Un équilibre précis entre densité de rembourrage, tension des surpiqûres et souplesse des plis.",
    func_a: "Belle par nature.",
    func_b: "Pratique par intention.",
    func_intro: "Touchez chaque point sur la silhouette pour explorer les fonctionnalités intégrées du modèle Classic.",
    func_cta: "Explorer la fiche Classic",
    look_title: "Shop the Look",
    look_sub: "Trois instants du quotidien portés par ADRIN.",
    atelier_a: "Imaginé avec intention.",
    atelier_b: "Façonné avec précision.",
    atelier_p:
      "Chaque création ADRIN prend forme dans notre atelier au Maroc, où le design contemporain rencontre le savoir-faire artisanal.",
    srv_1_t: "Livraison partout au Maroc",
    srv_1_d: "Expédition suivie vers toutes les villes sous 24h à 72h ouvrées.",
    srv_2_t: "Paiement à la livraison",
    srv_2_d: "Réglez votre commande en espèces directement à la réception.",
    srv_3_t: "Assistance via WhatsApp",
    srv_3_d: "Conseil personnalisé sur les dimensions, teintes et suivi de colis.",
    srv_4_t: "Créations originales ADRIN",
    srv_4_d: "Modèles dessinés et fabriqués exclusivement dans notre atelier.",
    col_page_title: "Collection Sculpturale",
    col_page_sub: "Quatre expressions du volume, pensées pour l’équilibre entre allure et usage quotidien.",
    footer_stmt: "L’élégance en volume — Maison marocaine de maroquinerie contemporaine, dessinée et façonnée au Maroc.",
    bag_title: "Panier ADRIN",
    brand_origin: "Designed & Crafted in Morocco"
  },
  ar: {
    ann_1: "التوصيل لجميع مدن المغرب",
    ann_2: "الدفع عند الاستلام",
    ann_3: "صُممت وصُنعت في المغرب",
    ann_4: "شحن سريع 24–72 ساعة · مشغل مغربي",
    nav_collections: "المجموعات",
    nav_new: "وصلنا حديثاً",
    nav_atelier: "مشغلنا",
    nav_home: "الرئيسية",
    nav_tracking: "تتبع الطلب",
    hero_kicker: "دار مستقلة · المغرب",
    hero_title_main: "الأناقةُ",
    hero_title_italic: "في الحجم.",
    hero_lead: "خطوط نحتية، أحجام متوازنة، وأناقة مصممة لإيقاع يومكِ.",
    hero_cta: "اكتشفي التشكيلة",
    hero_secondary: "مشغلنا",
    hero_trust_1: "✦ الدفع عند الاستلام",
    hero_trust_2: "✦ توصيل 24–72 ساعة بالمغرب",
    hero_trust_3: "✦ مشغل مغربي",
    intro_h2_a: "الحجم يصبح",
    intro_h2_b: "توقيعاً.",
    intro_body:
      "تعيد دار ADRIN ابتكار حقيبة التوت المعاصرة عبر تبطين هندسي ونسب مرنة. كل تصميم يجمع بين الحضور النحتي، الخفة الملموسة، والتنظيم الداخلي العملي.",
    pillar_1_t: "بساطة نحتية",
    pillar_1_d: "منحنيات نقية دون تكلف زائد.",
    pillar_2_t: "حِرفية مغربية",
    pillar_2_d: "تصميم وتصنيع داخل مشغلنا بالمغرب.",
    sig_title: "المجموعة التأسيسية",
    view_all_pieces: "استعراض كل التصاميم",
    vol_title_a: "فنّ الحجم",
    vol_title_b: "المتقن.",
    vol_lead: "توازن دقيق بين كثافة التبطين، شدّ الخياطة، وانسيابية الطيات.",
    func_a: "جميلة بطبعها.",
    func_b: "عملية بقصد.",
    func_intro: "انقري على كل نقطة فوق الحقيبة لاستكشاف التفاصيل العملية المدمجة في تصميم Classic.",
    func_cta: "استكشفي بطاقة Classic",
    look_title: "تسوّقي الإطلالة",
    look_sub: "ثلاث لحظات يومية ترافقها حقائب ADRIN.",
    atelier_a: "مُتخيّلة بعناية.",
    atelier_b: "ومشغولة بدقة.",
    atelier_p: "كل قطعة من ADRIN تتشكل في مشغلنا بالمغرب، حيث يلتقي التصميم المعاصر بالمهارة الحِرفية.",
    srv_1_t: "التوصيل لجميع مدن المغرب",
    srv_1_d: "شحن متتبع إلى كافة المدن خلال 24 إلى 72 ساعة عمل.",
    srv_2_t: "الدفع عند الاستلام",
    srv_2_d: "ادفعي نقداً بكل راحة عند استلام حقيبتك.",
    srv_3_t: "مرافقة عبر واتساب",
    srv_3_d: "استشارة خاصة حول المقاسات والألوان وتتبع الطلب.",
    srv_4_t: "إبداعات ADRIN الأصلية",
    srv_4_d: "موديلات مصممة ومصنعة حصرياً في مشغلنا.",
    col_page_title: "المجموعة النحتية",
    col_page_sub: "أربعة تعابير عن الحجم، صُممت للتوازن بين الحضور والعملية اليومية.",
    footer_stmt: "L’élégance en volume — دار مغربية للحقائب المعاصرة، مصممة ومشغولة في المغرب.",
    bag_title: "حقيبة التسوق",
    brand_origin: "صُممت وصُنعت في المغرب"
  }
};

const state = {
  lang: "fr",
  selectedColorByProduct: {},
  bag: JSON.parse(localStorage.getItem("adrin_bag") || "[]"),
  orders: JSON.parse(localStorage.getItem("adrin_orders") || "[]"),
  colFilter: "all",
  homeLineFilter: "all",
  colorFilter: "all",
  onlyAvailable: false,
  priceFilter: "all",
  sort: "featured",
  activeHotspot: "handles",
  currentPdpSlug: "classic-puffy-tote",
  directBuyItem: null
};

ADRIN_PRODUCTS.forEach((p) => {
  state.selectedColorByProduct[p.id] = p.colors[0].name;
});

function formatMAD(num) {
  return `${Number(num).toLocaleString("fr-FR")} MAD`;
}

function saveBag() {
  localStorage.setItem("adrin_bag", JSON.stringify(state.bag));
}

function showToast(msg) {
  const stack = document.getElementById("toastStack");
  const el = document.createElement("div");
  el.className = "toast-msg";
  el.textContent = msg;
  stack.appendChild(el);
  setTimeout(() => el.remove(), 3000);
}

// Product Card Builder
function buildProductTile(p) {
  const activeColor = state.selectedColorByProduct[p.id] || p.colors[0].name;
  return `
    <article class="product-tile">
      <div class="tile-media">
        <a href="#/product/${p.slug}" aria-label="${p.name}">
          <img src="${p.images[0]}" alt="${p.name}" class="img-primary" loading="lazy" />
          <img src="${p.images[1] || p.images[0]}" alt="${p.name} — vue portée" class="img-secondary" loading="lazy" />
        </a>
        <span class="tile-avail ${p.inStock ? "" : "out"}">${p.inStock ? "Disponible" : "Bientôt"}</span>
        <button class="tile-quick-btn" data-qv-id="${p.id}">Aperçu rapide</button>
      </div>
      <div class="tile-head">
        <h3 class="tile-name"><a href="#/product/${p.slug}">${p.name}</a></h3>
        <span class="tile-price">${formatMAD(p.price)}</span>
      </div>
      <p class="tile-sub">${p.subtitle}</p>
      <div class="tile-swatches">
        ${p.colors
          .map(
            (c) => `
          <button
            class="swatch-dot ${activeColor === c.name ? "active" : ""}"
            style="background:${c.hex}"
            title="${c.name}"
            data-tile-color="${p.id}"
            data-color-val="${c.name}"
            aria-label="Choisir teinte ${c.name}"
          ></button>
        `
          )
          .join("")}
      </div>
      <div class="tile-cro-actions">
        <button class="tile-add-btn" data-quick-add-id="${p.id}" ${!p.inStock ? "disabled" : ""}>
          ${p.inStock ? "+ Panier" : "Bientôt"}
        </button>
        <a href="#/product/${p.slug}" class="tile-pdp-btn">Détails</a>
      </div>
    </article>
  `;
}

function renderHomeSignature() {
  const grid = document.getElementById("homeSignatureGrid");
  const items =
    state.homeLineFilter === "all"
      ? ADRIN_PRODUCTS
      : ADRIN_PRODUCTS.filter((p) => p.line === state.homeLineFilter);
  grid.innerHTML = items.map(buildProductTile).join("");
}

// Collection Page Rendering
function renderCollectionGrid() {
  const grid = document.getElementById("collectionProductsGrid");
  let list = ADRIN_PRODUCTS.filter((p) => {
    const matchLine =
      state.colFilter === "all" ||
      (state.colFilter === "new" ? p.isNew : p.line === state.colFilter);
    const matchColor =
      state.colorFilter === "all" || p.colors.some((c) => c.name === state.colorFilter);
    const matchAvail = !state.onlyAvailable || p.inStock;
    const matchPrice =
      state.priceFilter === "all" ||
      (state.priceFilter === "under-1450" ? p.price < 1450 : p.price >= 1450);
    return matchLine && matchColor && matchAvail && matchPrice;
  });

  if (state.sort === "price-asc") list = [...list].sort((a, b) => a.price - b.price);
  if (state.sort === "price-desc") list = [...list].sort((a, b) => b.price - a.price);

  document.getElementById("colCountLine").textContent = `${list.length} création${list.length > 1 ? "s" : ""}`;
  grid.innerHTML =
    list.length > 0
      ? list.map(buildProductTile).join("")
      : `<p style="grid-column:1/-1;padding:2rem 0;">Aucune création ne correspond à ces filtres.</p>`;
}

// PDP Rendering
function renderPdp(slug) {
  const product = ADRIN_PRODUCTS.find((p) => p.slug === slug) || ADRIN_PRODUCTS[0];
  state.currentPdpSlug = product.slug;

  document.getElementById("pdpBreadcrumbName").textContent = product.name;
  document.getElementById("stickyPdpName").textContent = product.name;
  document.getElementById("stickyPdpPrice").textContent = formatMAD(product.price);
  document.getElementById("pdpMobileSticky").hidden = false;

  const activeColor = state.selectedColorByProduct[product.id] || product.colors[0].name;

  document.getElementById("pdpContainer").innerHTML = `
    <div class="pdp-gallery">
      <div class="pdp-thumbs">
        ${product.images
          .map(
            (img, i) => `
          <button class="pdp-thumb ${i === 0 ? "active" : ""}" data-pdp-thumb="${img}">
            <img src="${img}" alt="${product.name} angle ${i + 1}" />
          </button>
        `
          )
          .join("")}
      </div>
      <div class="pdp-main-stage" id="pdpMainStage" data-zoom-src="${product.images[0]}">
        <img src="${product.images[0]}" alt="${product.name}" id="pdpMainImg" />
        <span class="zoom-hint">Agrandir +</span>
      </div>
    </div>

    <div class="pdp-info-sticky">
      <span class="section-index">LIGNE ${product.line.toUpperCase()} · ADRIN</span>
      <h1 class="editorial-h2">${product.name}</h1>

      <div class="pdp-price-row">
        <span class="pdp-price">${formatMAD(product.price)}</span>
        <span class="pdp-stock-tag">${product.stockLabel}</span>
      </div>

      <p class="editorial-body">${product.description}</p>

      <div class="pdp-color-block">
        <span class="pdp-color-label">Teinte sélectionnée : <strong id="pdpColorName">${activeColor}</strong></span>
        <div class="tile-swatches">
          ${product.colors
            .map(
              (c) => `
            <button
              class="swatch-dot ${activeColor === c.name ? "active" : ""}"
              style="background:${c.hex};width:22px;height:22px;"
              data-pdp-color="${c.name}"
              title="${c.name}"
            ></button>
          `
            )
            .join("")}
        </div>
      </div>

      <div class="pdp-benefit-pills">
        <span>✦ Ordinateur 14"</span>
        <span>✦ Zip sécurisé</span>
        <span>✦ Ultra-léger</span>
        <span>✦ Atelier Maroc</span>
      </div>

      <div class="pdp-dispatch-strip">
        <span class="pulse-dot"></span>
        <span><strong>Expédié sous 24h</strong> · Livraison 24–72h au Maroc · <strong>0 MAD à avancer</strong></span>
      </div>

      <div class="pdp-cta-stack">
        <button class="btn-editorial btn-espresso btn-full btn-cod-hero" id="pdpBuyNowBtn" ${!product.inStock ? "disabled" : ""}>
          ${product.inStock ? "Commander maintenant · Paiement à la livraison" : "Bientôt disponible"}
        </button>
        <div class="pdp-secondary-row">
          <button class="btn-editorial btn-outline-dark" id="pdpAddBagBtn" ${!product.inStock ? "disabled" : ""}>
            Ajouter au panier
          </button>
          <a class="pdp-whatsapp-link" href="https://wa.me/212600000000?text=${encodeURIComponent(
            `Bonjour ADRIN, je souhaite des renseignements sur ${product.name} (${activeColor}).`
          )}" target="_blank" rel="noopener">
            WhatsApp Conciergerie
          </a>
        </div>
      </div>

      <!-- Buyer Psychology Risk-Reversal Grid -->
      <div class="pdp-trust-grid">
        <div><strong>✓ Paiement à la réception</strong><span>Réglez en espèces au livreur.</span></div>
        <div><strong>✓ Vérification du colis</strong><span>Contrôlez votre pièce à l’arrivée.</span></div>
        <div><strong>✓ Échange sous 7 jours</strong><span>Service client réactif au Maroc.</span></div>
        <div><strong>✓ Pochon ADRIN offert</strong><span>Emballage soigné prêt à offrir.</span></div>
      </div>

      <!-- Scannable 2x2 Specifications Grid (Visible by default) -->
      <div class="pdp-spec-grid">
        <div class="pdp-spec-card">
          <strong>Dimensions &amp; Poids</strong>
          <span>${product.dimensions}</span>
        </div>
        <div class="pdp-spec-card">
          <strong>Matières</strong>
          <span>${product.materials}</span>
        </div>
        <div class="pdp-spec-card">
          <strong>Organisation intérieure</strong>
          <span>${product.interior}</span>
        </div>
        <div class="pdp-spec-card">
          <strong>Détails &amp; Entretien</strong>
          <span>${product.functionalDetails} ${product.care}</span>
        </div>
      </div>
    </div>
  `;

  document.getElementById("pdpStorySection").innerHTML = `
    <div class="container pdp-story-grid">
      <div>
        <span class="section-index">L’HISTOIRE DU VOLUME</span>
        <h2 class="editorial-h2">Pensé pour durer, <em class="italic-serif">façonné au Maroc.</em></h2>
        <p class="editorial-body">${product.story}</p>
      </div>
      <div style="aspect-ratio:4/3;overflow:hidden;">
        <img src="assets/images/adrin-atelier.jpg" alt="Atelier ADRIN" class="espresso-grade" style="width:100%;height:100%;object-fit:cover;" />
      </div>
    </div>
  `;

  const related = ADRIN_PRODUCTS.filter((p) => p.id !== product.id);
  document.getElementById("pdpRelatedGrid").innerHTML = related.map(buildProductTile).join("");

  // PDP listeners
  document.querySelectorAll("[data-pdp-thumb]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const src = btn.dataset.pdpThumb;
      document.getElementById("pdpMainImg").src = src;
      document.getElementById("pdpMainStage").dataset.zoomSrc = src;
      document.querySelectorAll("[data-pdp-thumb]").forEach((t) => t.classList.toggle("active", t === btn));
    });
  });

  document.getElementById("pdpMainStage").addEventListener("click", (e) => {
    document.getElementById("lightboxImg").src = e.currentTarget.dataset.zoomSrc;
    document.getElementById("lightboxOverlay").hidden = false;
  });

  document.querySelectorAll("[data-pdp-color]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const col = btn.dataset.pdpColor;
      state.selectedColorByProduct[product.id] = col;
      document.getElementById("pdpColorName").textContent = col;
      document.querySelectorAll("[data-pdp-color]").forEach((b) => b.classList.toggle("active", b === btn));
    });
  });

  const addBagAction = () => {
    addToBag(product.id, state.selectedColorByProduct[product.id]);
    openBagDrawer();
  };

  const buyNowAction = () => {
    state.directBuyItem = {
      id: product.id,
      color: state.selectedColorByProduct[product.id],
      qty: 1
    };
    openCodModal();
  };

  document.getElementById("pdpAddBagBtn").addEventListener("click", addBagAction);
  document.getElementById("pdpBuyNowBtn").addEventListener("click", buyNowAction);
  document.getElementById("stickyPdpBuyBtn").onclick = buyNowAction;
}

// Bag Management
function addToBag(productId, color) {
  const product = ADRIN_PRODUCTS.find((p) => p.id === productId);
  if (!product || !product.inStock) {
    showToast("Cette pièce est prochainement disponible.");
    return;
  }
  const chosen = color || state.selectedColorByProduct[productId] || product.colors[0].name;
  const existing = state.bag.find((i) => i.id === productId && i.color === chosen);
  if (existing) existing.qty += 1;
  else state.bag.push({ id: productId, color: chosen, qty: 1 });
  saveBag();
  renderBag();
  const bagBtn = document.getElementById("bagOpenBtn");
  if (bagBtn) {
    bagBtn.classList.remove("bag-bounce");
    void bagBtn.offsetWidth;
    bagBtn.classList.add("bag-bounce");
  }
  showToast(`${product.name} (${chosen}) ajouté à votre panier`);
}

function renderBag() {
  const totalQty = state.bag.reduce((s, i) => s + i.qty, 0);
  document.getElementById("bagCount").textContent = totalQty;

  const listEl = document.getElementById("bagItemsList");
  const footEl = document.getElementById("bagFooter");

  if (state.bag.length === 0) {
    listEl.innerHTML = `<p style="margin-block:auto;text-align:center;color:var(--espresso-soft);">Votre sélection ADRIN est vide.</p>`;
    footEl.hidden = true;
    return;
  }

  footEl.hidden = false;
  let subtotal = 0;

  listEl.innerHTML = state.bag
    .map((item, idx) => {
      const p = ADRIN_PRODUCTS.find((x) => x.id === item.id);
      if (!p) return "";
      subtotal += p.price * item.qty;
      return `
        <div class="bag-item">
          <img src="${p.images[0]}" alt="${p.name}" />
          <div>
            <div class="bag-item-top">
              <strong>${p.name}</strong>
              <button style="border:none;background:none;cursor:pointer;font-size:0.78rem;" data-rm-bag="${idx}">Retirer</button>
            </div>
            <div style="font-size:0.8rem;color:var(--espresso-soft);">${item.color}</div>
            <div class="bag-item-bottom">
              <div class="qty-box">
                <button data-bag-qty="${idx}" data-d="-1">−</button>
                <span>${item.qty}</span>
                <button data-bag-qty="${idx}" data-d="1">+</button>
              </div>
              <strong>${formatMAD(p.price * item.qty)}</strong>
            </div>
          </div>
        </div>
      `;
    })
    .join("");

  document.getElementById("bagSubtotal").textContent = formatMAD(subtotal);
}

function openBagDrawer() {
  document.getElementById("bagDrawer").classList.add("open");
  document.getElementById("bagDrawer").setAttribute("aria-hidden", "false");
  document.getElementById("drawerBackdrop").hidden = false;
}

function closeAllDrawers() {
  document.getElementById("bagDrawer").classList.remove("open");
  document.getElementById("bagDrawer").setAttribute("aria-hidden", "true");
  document.getElementById("mobileDrawer").classList.remove("open");
  document.getElementById("drawerBackdrop").hidden = true;
}

// Moroccan COD Checkout
function getCheckoutItems() {
  return state.directBuyItem ? [state.directBuyItem] : state.bag;
}

function computeCityShipping(cityRaw) {
  const normalized = (cityRaw || "").trim().toLowerCase();
  if (!normalized) return { label: "Maroc", fee: 35 };
  if (
    normalized.includes("casa") ||
    normalized.includes("دار البيضاء") ||
    normalized.includes("البيضاء") ||
    normalized.includes("bouskoura")
  ) {
    return { label: cityRaw.trim(), fee: 25 };
  }
  return { label: cityRaw.trim(), fee: 35 };
}

function updateCodSummary() {
  const items = getCheckoutItems();
  const subtotal = items.reduce((s, item) => {
    const p = ADRIN_PRODUCTS.find((x) => x.id === item.id);
    return s + (p ? p.price * item.qty : 0);
  }, 0);

  const cityInput = document.getElementById("codCity");
  const { label, fee } = computeCityShipping(cityInput ? cityInput.value : "");

  document.getElementById("codCityLabel").textContent = label;
  const badge = document.getElementById("codShippingBadge");
  if (badge) badge.textContent = formatMAD(fee);
  document.getElementById("codSubtotal").textContent = formatMAD(subtotal);
  document.getElementById("codShippingFee").textContent = formatMAD(fee);
  document.getElementById("codTotal").textContent = formatMAD(subtotal + fee);
  document.getElementById("codRecapItems").innerHTML = items
    .map((i) => {
      const p = ADRIN_PRODUCTS.find((x) => x.id === i.id);
      return p ? `<div class="recap-line"><span>${p.name} · ${i.color} × ${i.qty}</span><span>${formatMAD(p.price * i.qty)}</span></div>` : "";
    })
    .join("");
}

function openCodModal() {
  closeAllDrawers();
  document.getElementById("codFormContainer").hidden = false;
  document.getElementById("codSuccessContainer").hidden = true;
  updateCodSummary();
  document.getElementById("codModal").hidden = false;
}

// Hotspots Section 07
function renderHotspot(key) {
  state.activeHotspot = key;
  const info = HOTSPOTS[key];
  document.getElementById("hotspotDetailPanel").innerHTML = `
    <h4>${info.title}</h4>
    <p>${info.desc}</p>
  `;
  document.querySelectorAll("[data-hotspot]").forEach((dot) => {
    dot.classList.toggle("active", dot.dataset.hotspot === key);
  });
  document.getElementById("hotspotPills").innerHTML = Object.entries(HOTSPOTS)
    .map(
      ([k, val]) => `
      <button class="hs-pill ${k === key ? "active" : ""}" data-hotspot-pill="${k}">${val.label}</button>
    `
    )
    .join("");
}

// Quick View Modal
function openQuickView(id) {
  const p = ADRIN_PRODUCTS.find((x) => x.id === id);
  if (!p) return;
  const activeColor = state.selectedColorByProduct[p.id] || p.colors[0].name;

  document.getElementById("qvBody").innerHTML = `
    <div style="aspect-ratio:3/3.8;background:var(--sand);overflow:hidden;">
      <img src="${p.images[0]}" alt="${p.name}" style="width:100%;height:100%;object-fit:cover;" />
    </div>
    <div>
      <span class="section-index">LIGNE ${p.line.toUpperCase()}</span>
      <h2 class="editorial-h2">${p.name}</h2>
      <p style="font-size:1.15rem;font-weight:600;margin-bottom:1rem;">${formatMAD(p.price)}</p>
      <p class="editorial-body">${p.description}</p>
      <p style="font-size:0.84rem;color:var(--espresso-soft);margin-bottom:1.25rem;">${p.dimensions}</p>
      <div style="display:grid;gap:0.65rem;">
        <button class="btn-editorial btn-espresso" id="qvAddBtn" ${!p.inStock ? "disabled" : ""}>
          ${p.inStock ? `Ajouter (${activeColor})` : "Bientôt disponible"}
        </button>
        <a href="#/product/${p.slug}" class="btn-editorial btn-outline-dark" id="qvPdpLink">Voir la fiche complète</a>
      </div>
    </div>
  `;

  document.getElementById("quickViewModal").hidden = false;
  document.getElementById("qvAddBtn").addEventListener("click", () => {
    addToBag(p.id, activeColor);
    document.getElementById("quickViewModal").hidden = true;
    openBagDrawer();
  });
  document.getElementById("qvPdpLink").addEventListener("click", () => {
    document.getElementById("quickViewModal").hidden = true;
  });
}

// Language Toggle FR / AR (RTL)
function setLanguage(lang) {
  state.lang = lang;
  const html = document.documentElement;
  html.lang = lang;
  html.dir = lang === "ar" ? "rtl" : "ltr";
  document.body.classList.toggle("lang-ar", lang === "ar");
  document.body.classList.toggle("lang-fr", lang === "fr");
  document.getElementById("langLabel").textContent = lang === "fr" ? "AR" : "FR";

  document.querySelectorAll("[data-i18n]").forEach((el) => {
    const key = el.dataset.i18n;
    if (I18N[lang][key]) el.textContent = I18N[lang][key];
  });

  document.querySelectorAll("[data-set-lang]").forEach((btn) => {
    btn.classList.toggle("active", btn.dataset.setLang === lang);
  });
}

// Hash Router
function handleRoute() {
  const hash = window.location.hash || "#/home";
  const views = {
    home: document.getElementById("viewHome"),
    collection: document.getElementById("viewCollection"),
    product: document.getElementById("viewProduct"),
    tracking: document.getElementById("viewTracking")
  };

  Object.values(views).forEach((v) => (v.hidden = true));
  document.getElementById("pdpMobileSticky").hidden = true;

  if (hash.startsWith("#/collection")) {
    views.collection.hidden = false;
    if (hash.includes("filter=new")) {
      state.colFilter = "new";
    }
    renderCollectionGrid();
    updateHeaderAppearance(true);
    window.scrollTo(0, 0);
  } else if (hash.startsWith("#/product/")) {
    const slug = hash.replace("#/product/", "").split("?")[0];
    views.product.hidden = false;
    renderPdp(slug);
    updateHeaderAppearance(true);
    window.scrollTo(0, 0);
  } else if (hash.startsWith("#/tracking")) {
    views.tracking.hidden = false;
    updateHeaderAppearance(true);
    window.scrollTo(0, 0);
  } else {
    views.home.hidden = false;
    updateHeaderAppearance(false);
    if (hash.includes("#atelier")) {
      setTimeout(() => {
        document.getElementById("atelier")?.scrollIntoView({ behavior: "smooth" });
      }, 60);
    } else if (hash === "#signature") {
      setTimeout(() => {
        document.getElementById("signature")?.scrollIntoView({ behavior: "smooth" });
      }, 40);
    } else {
      window.scrollTo(0, 0);
    }
  }
}

function updateHeaderAppearance(forceSolid = false) {
  const header = document.getElementById("siteHeader");
  const isHome = !window.location.hash || window.location.hash.startsWith("#/home");
  const shouldSolid = forceSolid || !isHome || window.scrollY > 60;
  header.classList.toggle("solid", shouldSolid);
  header.classList.toggle("transparent", !shouldSolid);
}

// Scroll Reveal Observer
function initScrollReveals() {
  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add("is-visible");
          observer.unobserve(entry.target);
        }
      });
    },
    { threshold: 0.12 }
  );
  document.querySelectorAll(".reveal-block").forEach((el) => observer.observe(el));
}

// Global Event Bindings
function setupListeners() {
  window.addEventListener("scroll", () => updateHeaderAppearance(false));
  window.addEventListener("hashchange", handleRoute);

  document.getElementById("langToggleBtn").addEventListener("click", () => {
    setLanguage(state.lang === "fr" ? "ar" : "fr");
  });
  document.querySelectorAll("[data-set-lang]").forEach((btn) => {
    btn.addEventListener("click", () => setLanguage(btn.dataset.setLang));
  });

  // Mobile Menu
  document.getElementById("mobileNavBtn").addEventListener("click", () => {
    document.getElementById("mobileDrawer").classList.add("open");
    document.getElementById("drawerBackdrop").hidden = false;
  });
  document.getElementById("mobileDrawerClose").addEventListener("click", closeAllDrawers);
  document.querySelectorAll("[data-close-mobile]").forEach((a) => {
    a.addEventListener("click", closeAllDrawers);
  });

  // Bag & Backdrop
  document.getElementById("bagOpenBtn").addEventListener("click", openBagDrawer);
  document.getElementById("bagCloseBtn").addEventListener("click", closeAllDrawers);
  document.getElementById("drawerBackdrop").addEventListener("click", closeAllDrawers);

  document.getElementById("openCodCheckoutBtn").addEventListener("click", () => {
    state.directBuyItem = null;
    openCodModal();
  });

  // Home signature quick line tabs
  document.getElementById("homeQuickTabs")?.addEventListener("click", (e) => {
    const tab = e.target.closest("[data-home-line]");
    if (!tab) return;
    state.homeLineFilter = tab.dataset.homeLine;
    document.querySelectorAll("[data-home-line]").forEach((t) => t.classList.toggle("active", t === tab));
    renderHomeSignature();
  });

  // Collection filters
  document.querySelectorAll("[data-col-filter]").forEach((chip) => {
    chip.addEventListener("click", () => {
      state.colFilter = chip.dataset.colFilter;
      document.querySelectorAll("[data-col-filter]").forEach((c) => c.classList.toggle("active", c === chip));
      renderCollectionGrid();
    });
  });

  document.getElementById("colColorFilters").addEventListener("click", (e) => {
    const btn = e.target.closest("[data-color-filter]");
    if (!btn) return;
    state.colorFilter = btn.dataset.colorFilter;
    document.querySelectorAll("[data-color-filter]").forEach((b) => b.classList.toggle("active", b === btn));
    renderCollectionGrid();
  });

  document.getElementById("onlyAvailableToggle").addEventListener("change", (e) => {
    state.onlyAvailable = e.target.checked;
    renderCollectionGrid();
  });

  document.getElementById("colPriceFilter").addEventListener("change", (e) => {
    state.priceFilter = e.target.value;
    renderCollectionGrid();
  });

  document.getElementById("colSortSelect").addEventListener("change", (e) => {
    state.sort = e.target.value;
    renderCollectionGrid();
  });

  // Hotspots
  document.querySelectorAll("[data-hotspot]").forEach((dot) => {
    dot.addEventListener("click", () => renderHotspot(dot.dataset.hotspot));
  });
  document.getElementById("hotspotPills").addEventListener("click", (e) => {
    const pill = e.target.closest("[data-hotspot-pill]");
    if (pill) renderHotspot(pill.dataset.hotspotPill);
  });

  // Motion Editorial Pause/Play (optional)
  document.getElementById("motionToggleBtn")?.addEventListener("click", (e) => {
    const img = document.getElementById("motionPosterImg");
    const paused = img.classList.toggle("paused");
    e.currentTarget.textContent = paused ? "Play Motion" : "Pause Motion";
  });

  // Delegated clicks
  document.body.addEventListener("click", (e) => {
    const quickAddBtn = e.target.closest("[data-quick-add-id]");
    if (quickAddBtn) {
      const pid = Number(quickAddBtn.dataset.quickAddId);
      addToBag(pid, state.selectedColorByProduct[pid]);
      openBagDrawer();
      return;
    }

    const qvBtn = e.target.closest("[data-qv-id]");
    if (qvBtn) {
      openQuickView(Number(qvBtn.dataset.qvId));
      return;
    }

    const colorBtn = e.target.closest("[data-tile-color]");
    if (colorBtn) {
      const pid = Number(colorBtn.dataset.tileColor);
      state.selectedColorByProduct[pid] = colorBtn.dataset.colorVal;
      renderHomeSignature();
      if (!document.getElementById("viewCollection").hidden) renderCollectionGrid();
      return;
    }

    const lookBtn = e.target.closest("[data-open-pdp]");
    if (lookBtn) {
      window.location.hash = `#/product/${lookBtn.dataset.openPdp}`;
      return;
    }

    const qtyBtn = e.target.closest("[data-bag-qty]");
    if (qtyBtn) {
      const idx = Number(qtyBtn.dataset.bagQty);
      const d = Number(qtyBtn.dataset.d);
      state.bag[idx].qty += d;
      if (state.bag[idx].qty <= 0) state.bag.splice(idx, 1);
      saveBag();
      renderBag();
      return;
    }

    const rmBtn = e.target.closest("[data-rm-bag]");
    if (rmBtn) {
      state.bag.splice(Number(rmBtn.dataset.rmBag), 1);
      saveBag();
      renderBag();
      return;
    }

    const policyBtn = e.target.closest("[data-policy]");
    if (policyBtn) {
      e.preventDefault();
      const map = {
        delivery: {
          t: "Livraison partout au Maroc",
          b: "Les commandes confirmées sont expédiées depuis notre atelier au Maroc sous 24h ouvrées. Délai moyen : 24h à Casablanca, 48–72h pour les autres villes."
        },
        returns: {
          t: "Politique d’échange et de retour",
          b: "Vous disposez de 7 jours après réception pour demander un échange ou retour d’une pièce non portée dans son pochon d’origine."
        },
        privacy: {
          t: "Confidentialité",
          b: "Vos coordonnées (nom, téléphone, adresse) sont utilisées exclusivement pour le traitement et la livraison de votre commande ADRIN."
        },
        terms: {
          t: "Conditions générales",
          b: "Les prix sont affichés en dirhams marocains (MAD). Le règlement s’effectue en espèces à la livraison."
        }
      };
      const item = map[policyBtn.dataset.policy];
      document.getElementById("policyBody").innerHTML = `<h3 class="editorial-h2">${item.t}</h3><p class="editorial-body">${item.b}</p>`;
      document.getElementById("policyModal").hidden = false;
    }
  });

  // COD Form (free-text city updates shipping outside inputs)
  document.getElementById("codCity").addEventListener("input", updateCodSummary);
  document.getElementById("codCloseBtn").addEventListener("click", () => {
    document.getElementById("codModal").hidden = true;
  });
  document.getElementById("codForm").addEventListener("submit", (e) => {
    e.preventDefault();
    const ref = `ADR-2026-${Math.floor(1000 + Math.random() * 9000)}`;
    const name = document.getElementById("codName").value.trim();
    const city = document.getElementById("codCity").value;
    const total = document.getElementById("codTotal").textContent;

    state.orders.push({ ref, name, city, total, status: "Nouvelle commande", date: new Date().toLocaleDateString("fr-FR") });
    localStorage.setItem("adrin_orders", JSON.stringify(state.orders));

    document.getElementById("codRefBadge").textContent = ref;
    document.getElementById("codSuccessText").textContent = `Merci ${name}. Votre commande pour ${city} (${total} à la livraison) a été enregistrée.`;
    document.getElementById("codFormContainer").hidden = true;
    document.getElementById("codSuccessContainer").hidden = false;

    if (!state.directBuyItem) {
      state.bag = [];
      saveBag();
      renderBag();
    }
    state.directBuyItem = null;
  });
  document.getElementById("codDoneBtn").addEventListener("click", () => {
    document.getElementById("codModal").hidden = true;
  });

  // Tracking lookup
  document.getElementById("trackingForm").addEventListener("submit", (e) => {
    e.preventDefault();
    const q = document.getElementById("trackingInput").value.trim().toUpperCase();
    const match = state.orders.find((o) => o.ref === q);
    const out = document.getElementById("trackingResult");
    out.hidden = false;
    out.innerHTML = match
      ? `<strong>${match.ref}</strong> · Statut : <strong>${match.status}</strong><br/>Destination : ${match.city} · Montant COD : ${match.total}`
      : `Commande <strong>${q}</strong> non trouvée dans cette session locale (créez une commande test via « Acheter maintenant » pour tester le suivi).`;
  });

  // Modals close
  document.getElementById("qvCloseBtn").addEventListener("click", () => (document.getElementById("quickViewModal").hidden = true));
  document.getElementById("lightboxCloseBtn").addEventListener("click", () => (document.getElementById("lightboxOverlay").hidden = true));
  document.getElementById("policyCloseBtn").addEventListener("click", () => (document.getElementById("policyModal").hidden = true));

  // Search Modal
  const searchModal = document.getElementById("searchModal");
  const searchInput = document.getElementById("globalSearchInput");
  const searchResults = document.getElementById("globalSearchResults");

  const renderSearch = (q = "") => {
    const query = q.trim().toLowerCase();
    const hits = ADRIN_PRODUCTS.filter(
      (p) => !query || p.name.toLowerCase().includes(query) || p.line.toLowerCase().includes(query) || p.subtitle.toLowerCase().includes(query)
    );
    searchResults.innerHTML = hits
      .map(
        (p) => `
      <div class="search-row" data-pick-pdp="${p.slug}">
        <img src="${p.images[0]}" alt="${p.name}" />
        <div style="flex:1;">
          <strong>${p.name}</strong>
          <div style="font-size:0.8rem;color:var(--espresso-soft);">${p.subtitle}</div>
        </div>
        <span>${formatMAD(p.price)}</span>
      </div>
    `
      )
      .join("");
  };

  document.getElementById("searchOpenBtn").addEventListener("click", () => {
    searchModal.hidden = false;
    searchInput.value = "";
    renderSearch("");
    setTimeout(() => searchInput.focus(), 40);
  });
  searchInput.addEventListener("input", (e) => renderSearch(e.target.value));
  searchResults.addEventListener("click", (e) => {
    const row = e.target.closest("[data-pick-pdp]");
    if (!row) return;
    searchModal.hidden = true;
    window.location.hash = `#/product/${row.dataset.pickPdp}`;
  });
  document.getElementById("searchCloseBtn").addEventListener("click", () => (searchModal.hidden = true));

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
      closeAllDrawers();
      document.getElementById("quickViewModal").hidden = true;
      document.getElementById("codModal").hidden = true;
      document.getElementById("lightboxOverlay").hidden = true;
      document.getElementById("policyModal").hidden = true;
      searchModal.hidden = true;
    }
  });
}

// Kinetic Multi-Slide Hero & Scroll Parallax
function initHeroSlider() {
  const slides = document.querySelectorAll("#heroSlides .hero-slide");
  const controls = document.querySelectorAll("#heroSlideControls [data-go-slide]");
  if (slides.length < 2) return;

  let current = 0;
  let timer = null;

  const goToSlide = (idx) => {
    current = (idx + slides.length) % slides.length;
    slides.forEach((s, i) => s.classList.toggle("active", i === current));
    controls.forEach((c, i) => {
      c.classList.remove("active");
      if (i === current) {
        void c.offsetWidth;
        c.classList.add("active");
      }
    });
  };

  const resetTimer = () => {
    clearInterval(timer);
    timer = setInterval(() => goToSlide(current + 1), 5500);
  };

  controls.forEach((btn) => {
    btn.addEventListener("click", () => {
      goToSlide(Number(btn.dataset.goSlide));
      resetTimer();
    });
  });

  resetTimer();
}

function initSubtleParallax() {
  if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
  let ticking = false;
  window.addEventListener(
    "scroll",
    () => {
      if (ticking) return;
      ticking = true;
      requestAnimationFrame(() => {
        document.querySelectorAll(".parallax-img").forEach((img) => {
          const rect = img.getBoundingClientRect();
          const offset = (rect.top / window.innerHeight - 0.5) * -18;
          img.style.transform = `scale(1.08) translateY(${offset.toFixed(1)}px)`;
        });
        ticking = false;
      });
    },
    { passive: true }
  );
}

// Init
renderHomeSignature();
renderHotspot("handles");
renderBag();
setupListeners();
initHeroSlider();
initSubtleParallax();
initScrollReveals();
handleRoute();
