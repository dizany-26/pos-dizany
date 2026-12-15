(() => {
    const storageKey = 'dizany_catalog_cart_v1';
    const rootEl = document.documentElement;
    const themeStorageKey = rootEl.dataset.catalogThemeKey || 'dizany-catalog-theme:default';
    const catalogEmpresaId = rootEl.dataset.catalogEmpresaId || 'default';
    const themeToggle = document.querySelector('[data-catalog-theme-toggle]');
    const themeColor = document.querySelector('meta[name="theme-color"]');

    function applyCatalogTheme(theme) {
        const selected = theme === 'dark' ? 'dark' : 'light';
        const isDark = selected === 'dark';
        rootEl.setAttribute('data-catalog-theme', selected);
        rootEl.setAttribute('data-theme-context', 'catalog');
        localStorage.setItem(themeStorageKey, selected);
        themeColor?.setAttribute('content', isDark ? '#07162b' : '#ffffff');
        if (themeToggle) {
            themeToggle.setAttribute('aria-pressed', String(isDark));
            themeToggle.setAttribute('aria-label', isDark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
            themeToggle.setAttribute('title', isDark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
        }
        document.dispatchEvent(new CustomEvent('dizany:catalog-theme-changed', {
            detail: {
                theme: selected,
                context: 'catalog',
                empresaId: catalogEmpresaId,
                storageKey: themeStorageKey,
            },
        }));
    }

    applyCatalogTheme(localStorage.getItem(themeStorageKey));
    themeToggle?.addEventListener('click', () => {
        const current = document.documentElement.getAttribute('data-catalog-theme');
        applyCatalogTheme(current === 'dark' ? 'light' : 'dark');
    });

    const scrollTopButton = document.querySelector('[data-scroll-top]');
    const syncScrollTopButton = () => {
        const visible = window.scrollY > Math.max(360, window.innerHeight * .55);
        scrollTopButton?.classList.toggle('is-visible', visible);
        scrollTopButton?.setAttribute('aria-hidden', String(!visible));
        if (scrollTopButton) scrollTopButton.tabIndex = visible ? 0 : -1;
    };
    scrollTopButton?.addEventListener('click', () => window.scrollTo({top: 0, behavior: 'smooth'}));
    window.addEventListener('scroll', syncScrollTopButton, {passive: true});
    syncScrollTopButton();

    const carousel = document.querySelector('[data-catalog-carousel]');
    const carouselTrack = carousel?.querySelector('[data-carousel-track]');
    const carouselViewport = carousel?.querySelector('[data-carousel-viewport]');
    const carouselSlides = [...(carousel?.querySelectorAll('[data-carousel-track] > article') || [])];
    const carouselDots = [...(carousel?.querySelectorAll('[data-carousel-dot]') || [])];
    const carouselStatus = carousel?.querySelector('[data-carousel-status]');
    const carouselProgress = carousel?.querySelector('[data-carousel-progress]');
    const carouselDelay = 6000;
    const carouselReduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let carouselIndex = 0;
    let carouselPosition = 0;
    let carouselTimer = null;
    let carouselPaused = false;
    let carouselPointerStart = 0;
    let carouselPointerDelta = 0;
    let carouselDragging = false;

    if (carouselTrack && carouselSlides.length > 1) {
        const firstClone = carouselSlides[0].cloneNode(true);
        const lastClone = carouselSlides[carouselSlides.length - 1].cloneNode(true);
        [firstClone, lastClone].forEach(clone => {
            clone.dataset.carouselClone = 'true';
            clone.setAttribute('aria-hidden', 'true');
            clone.querySelectorAll('a,button').forEach(control => control.tabIndex = -1);
        });
        carouselTrack.prepend(lastClone);
        carouselTrack.append(firstClone);
        carouselTrack.style.transition = 'none';
        carouselTrack.style.transform = 'translate3d(-100%,0,0)';
        void carouselTrack.offsetWidth;
        carouselTrack.style.transition = '';
    }

    const resetCarouselProgress = () => {
        if (!carouselProgress || carouselPaused) return;
        carouselProgress.classList.remove('is-running');
        void carouselProgress.offsetWidth;
        carouselProgress.classList.add('is-running');
    };
    const scheduleCarousel = () => {
        clearTimeout(carouselTimer);
        if (carouselPaused || carouselSlides.length < 2 || document.hidden || carouselReduceMotion) return;
        carouselTimer = window.setTimeout(() => showCarouselSlide(carouselIndex + 1), carouselDelay);
        resetCarouselProgress();
    };
    const showCarouselSlide = (index, userInitiated = false) => {
        if (!carouselSlides.length) return;
        carouselPosition = index;
        carouselIndex = (index + carouselSlides.length) % carouselSlides.length;
        carouselTrack.style.transition = '';
        carouselTrack.style.transform = `translate3d(-${(carouselPosition + (carouselSlides.length > 1 ? 1 : 0)) * 100}%,0,0)`;
        carouselSlides.forEach((slide, i) => {
            const active = i === carouselIndex;
            slide.setAttribute('aria-hidden', String(!active));
            slide.querySelectorAll('a,button').forEach(control => control.tabIndex = active ? 0 : -1);
        });
        carouselDots.forEach((dot, i) => {
            dot.classList.toggle('active', i === carouselIndex);
            if (i === carouselIndex) dot.setAttribute('aria-current', 'true');
            else dot.removeAttribute('aria-current');
        });
        if (carouselStatus && userInitiated) carouselStatus.textContent = `Promoción ${carouselIndex + 1} de ${carouselSlides.length}`;
        scheduleCarousel();
    };
    carouselTrack?.addEventListener('transitionend', event => {
        if (event.propertyName !== 'transform' || carouselSlides.length < 2) return;
        if (carouselPosition >= carouselSlides.length) carouselPosition = 0;
        else if (carouselPosition < 0) carouselPosition = carouselSlides.length - 1;
        else return;
        carouselTrack.style.transition = 'none';
        carouselTrack.style.transform = `translate3d(-${(carouselPosition + 1) * 100}%,0,0)`;
        void carouselTrack.offsetWidth;
        carouselTrack.style.transition = '';
    });
    const pauseCarousel = () => {
        carouselPaused = true;
        clearTimeout(carouselTimer);
        carousel?.classList.add('is-paused');
    };
    const resumeCarousel = () => {
        carouselPaused = false;
        carousel?.classList.remove('is-paused');
        scheduleCarousel();
    };

    carouselDots.forEach(dot => dot.addEventListener('click', () => showCarouselSlide(Number(dot.dataset.carouselDot), true)));
    carousel?.addEventListener('mouseenter', pauseCarousel);
    carousel?.addEventListener('mouseleave', resumeCarousel);
    carousel?.addEventListener('focusin', pauseCarousel);
    carousel?.addEventListener('focusout', event => {
        if (!carousel.contains(event.relatedTarget)) resumeCarousel();
    });
    carousel?.addEventListener('keydown', event => {
        if (event.key === 'ArrowLeft') { event.preventDefault(); showCarouselSlide(carouselIndex - 1, true); }
        if (event.key === 'ArrowRight') { event.preventDefault(); showCarouselSlide(carouselIndex + 1, true); }
        if (event.key === 'Home') { event.preventDefault(); showCarouselSlide(0, true); }
        if (event.key === 'End') { event.preventDefault(); showCarouselSlide(carouselSlides.length - 1, true); }
    });
    carouselViewport?.addEventListener('pointerdown', event => {
        if (carouselSlides.length < 2 || event.button > 0) return;
        carouselPointerStart = event.clientX;
        carouselPointerDelta = 0;
        carouselDragging = false;
        carouselViewport.setPointerCapture(event.pointerId);
        carouselViewport.classList.add('is-dragging');
        pauseCarousel();
    });
    carouselViewport?.addEventListener('pointermove', event => {
        if (!carouselViewport.hasPointerCapture(event.pointerId)) return;
        carouselPointerDelta = event.clientX - carouselPointerStart;
        if (Math.abs(carouselPointerDelta) > 7) carouselDragging = true;
        carouselTrack.style.transition = 'none';
        carouselTrack.style.transform = `translate3d(calc(-${(carouselPosition + (carouselSlides.length > 1 ? 1 : 0)) * 100}% + ${carouselPointerDelta}px),0,0)`;
    });
    const finishCarouselDrag = event => {
        if (!carouselViewport?.hasPointerCapture(event.pointerId)) return;
        carouselViewport.releasePointerCapture(event.pointerId);
        carouselViewport.classList.remove('is-dragging');
        const threshold = Math.min(100, carouselViewport.clientWidth * .14);
        const direction = Math.abs(carouselPointerDelta) >= threshold ? (carouselPointerDelta < 0 ? 1 : -1) : 0;
        showCarouselSlide(carouselPosition + direction, direction !== 0);
        window.setTimeout(resumeCarousel, 250);
    };
    carouselViewport?.addEventListener('pointerup', finishCarouselDrag);
    carouselViewport?.addEventListener('pointercancel', finishCarouselDrag);
    carouselViewport?.addEventListener('click', event => {
        if (carouselDragging) { event.preventDefault(); event.stopPropagation(); carouselDragging = false; }
    }, true);
    document.addEventListener('visibilitychange', () => document.hidden ? pauseCarousel() : resumeCarousel());
    if ('IntersectionObserver' in window && carousel) {
        new IntersectionObserver(([entry]) => entry.isIntersecting ? resumeCarousel() : pauseCarousel(), {threshold: .25}).observe(carousel);
    }
    showCarouselSlide(0);
    window.addEventListener('storage', event => {
        if (event.key === 'dizany-carousel-updated') window.location.reload();
    });

    const products = [...document.querySelectorAll('[data-product]')];
    const catalogSidebar = document.querySelector('[data-catalog-sidebar]');
    const categoriesDropdown = document.querySelector('[data-categories-dropdown]');
    const categoriesTrigger = document.querySelector('[data-categories-trigger]');
    const categoriesTriggerLabel = document.querySelector('[data-categories-trigger-label]');
    const categoriesPanel = document.querySelector('[data-categories-panel]');
    const detailSelectBox = document.querySelector('[data-detail-select]');
    const detailSelectNative = detailSelectBox?.querySelector('[data-detail-presentation]');
    const detailSelectTrigger = detailSelectBox?.querySelector('[data-detail-select-trigger]');
    const detailSelectLabel = detailSelectBox?.querySelector('[data-detail-select-label]');
    const detailSelectMenu = detailSelectBox?.querySelector('[data-detail-select-menu]');
    const drawer = document.querySelector('[data-cart-drawer]');
    const itemsBox = document.querySelector('[data-cart-items]');
    const emptyBox = document.querySelector('[data-cart-empty]');
    const summary = document.querySelector('[data-cart-summary]');
    const data = document.getElementById('catalogData');
    const searchInput = document.getElementById('searchInput');
    const clearSearchButton = document.querySelector('[data-clear-search]');
    let category = 'all';
    let cart = [];
    let modalProduct = null;
    let modalQuantity = 1;
    let detailQuantity = 1;
    const igvPercent = Math.max(0, Number(data?.dataset.igv || 0));

    const closeDetailSelect = (restoreFocus = false) => {
        if (!detailSelectMenu || detailSelectMenu.hidden) return;
        detailSelectMenu.hidden = true;
        detailSelectMenu.classList.remove('open-up');
        detailSelectBox?.classList.remove('is-open');
        detailSelectTrigger?.setAttribute('aria-expanded', 'false');
        if (restoreFocus) detailSelectTrigger?.focus();
    };

    const closeCategoriesMenu = (restoreFocus = false) => {
        if (!categoriesPanel || categoriesPanel.hidden) return;
        categoriesPanel.hidden = true;
        categoriesTrigger?.classList.remove('is-open');
        categoriesTrigger?.setAttribute('aria-expanded', 'false');
        if (restoreFocus) categoriesTrigger?.focus();
    };

    const syncCategoryTriggerState = () => {
        if (!categoriesTrigger || !categoriesTriggerLabel) return;
        const hasSelection = category !== 'all';
        categoriesTrigger.classList.toggle('has-active-selection', hasSelection);
        if (hasSelection) {
            const activeItem = categoriesPanel?.querySelector(`[data-category="${CSS.escape(category)}"]`);
            categoriesTriggerLabel.textContent = activeItem?.dataset.categoryLabel || 'Categoría';
        } else {
            categoriesTriggerLabel.textContent = 'Categorías';
        }
    };

    const syncStickyMeasurements = () => {
        const headerHeight = document.querySelector('.site-header')?.getBoundingClientRect().height || 0;
        const sidebarHeight = catalogSidebar?.getBoundingClientRect().height || 0;
        document.documentElement.style.setProperty('--catalog-header-height', `${Math.ceil(headerHeight)}px`);
        document.documentElement.style.setProperty('--catalog-sidebar-height', `${Math.ceil(sidebarHeight)}px`);
        syncStickyState();
    };

    const syncStickyState = () => {
        const headerHeight = Number.parseFloat(getComputedStyle(document.documentElement)
            .getPropertyValue('--catalog-header-height')) || 0;
        const sidebarHeight = Number.parseFloat(getComputedStyle(document.documentElement)
            .getPropertyValue('--catalog-sidebar-height')) || 0;
        const mobile = window.matchMedia('(max-width: 900px)').matches;

        catalogSidebar?.classList.toggle(
            'is-stuck',
            mobile && catalogSidebar.getBoundingClientRect().top <= headerHeight + 1
        );

    };

    if ('ResizeObserver' in window) {
        const stickyObserver = new ResizeObserver(syncStickyMeasurements);
        document.querySelector('.site-header') && stickyObserver.observe(document.querySelector('.site-header'));
        catalogSidebar && stickyObserver.observe(catalogSidebar);
    }
    window.addEventListener('resize', syncStickyMeasurements, { passive: true });
    window.addEventListener('scroll', syncStickyState, { passive: true });
    syncStickyMeasurements();

    try {
        cart = JSON.parse(localStorage.getItem(storageKey)) || [];
    } catch (_) {
        cart = [];
    }

    const currentCatalog = new Map(products.map(card => {
        const add = card.querySelector('[data-add-product]');
        if (!add) return [card.dataset.id, null];
        return [card.dataset.id, {
            name: add.dataset.name,
            detailUrl: add.dataset.detailUrl,
            image: add.dataset.image,
            stock: Number(add.dataset.stock),
            presentations: JSON.parse(add.dataset.presentations)
        }];
    }));
    cart = cart.map(item => {
        const current = currentCatalog.get(String(item.id));
        return current ? {...item, ...current} : item;
    }).filter(item => item?.presentations?.length && item.stock > 0);

    const money = value => Number(value || 0).toFixed(2);
    const finalPrice = basePrice => Number(basePrice || 0) * (1 + igvPercent / 100);
    const save = () => localStorage.setItem(storageKey, JSON.stringify(cart));
    const presentation = item => item.presentations.find(p => p.key === item.presentation) || item.presentations[0];
    const escapeHtml = value => String(value).replace(/[&<>"']/g, char => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    })[char]);

    function openCart() {
        document.body.classList.add('cart-open');
        drawer.setAttribute('aria-hidden', 'false');
    }

    function closeCart() {
        document.body.classList.remove('cart-open');
        drawer.setAttribute('aria-hidden', 'true');
    }

    function openProduct(card) {
        const add = card.querySelector('[data-add-product]');
        if (!add || add.disabled) return;
        modalProduct = {
            id: add.dataset.id,
            name: add.dataset.name,
            image: add.dataset.image,
            images: JSON.parse(card.dataset.images || '[]'),
            stock: Number(add.dataset.stock),
            description: card.dataset.description,
            category: card.dataset.categoryName,
            presentations: JSON.parse(add.dataset.presentations)
        };
        modalQuantity = 1;
        const modal = document.querySelector('[data-product-modal]');
        modal.querySelector('[data-modal-name]').textContent = modalProduct.name;
        modal.querySelector('[data-modal-category]').textContent = modalProduct.category;
        modal.querySelector('[data-modal-description]').textContent = modalProduct.description;
        const galleryImages = modalProduct.images.length ? modalProduct.images : (modalProduct.image ? [modalProduct.image] : []);
        modal.querySelector('[data-modal-image]').innerHTML = galleryImages[0]
            ? `<img src="${escapeHtml(galleryImages[0])}" alt="${escapeHtml(modalProduct.name)}">`
            : '<span>D</span>';
        const thumbnails = modal.querySelector('[data-modal-thumbnails]');
        thumbnails.hidden = galleryImages.length < 2;
        thumbnails.innerHTML = galleryImages.map((image, index) => `
            <button type="button" class="${index === 0 ? 'active' : ''}" data-gallery-image="${escapeHtml(image)}" aria-label="Ver imagen ${index + 1}">
                <img src="${escapeHtml(image)}" alt="">
            </button>
        `).join('');
        const select = modal.querySelector('[data-modal-presentation]');
        select.innerHTML = modalProduct.presentations
            .filter(p => p.factor <= modalProduct.stock)
            .map(p => `<option value="${p.key}">${p.name} · ${p.factor} un.</option>`).join('');
        updateModal();
        modal.hidden = false;
        document.body.classList.add('modal-open');
    }

    function closeProduct() {
        document.querySelector('[data-product-modal]').hidden = true;
        document.body.classList.remove('modal-open');
        modalProduct = null;
    }

    function animateToCart(source) {
        const target = document.querySelector('.header-cart');
        if (!source || !target) return;

        const sourceRect = source.getBoundingClientRect();
        const targetRect = target.getBoundingClientRect();
        const image = source.querySelector('img');
        const flyer = document.createElement('span');
        flyer.className = 'cart-flyer';
        flyer.innerHTML = image
            ? `<img src="${escapeHtml(image.src)}" alt="">`
            : '<b>+</b>';
        flyer.style.left = `${sourceRect.left + sourceRect.width / 2 - 24}px`;
        flyer.style.top = `${sourceRect.top + sourceRect.height / 2 - 24}px`;
        document.body.appendChild(flyer);

        requestAnimationFrame(() => {
            flyer.style.transform = `translate(${targetRect.left + targetRect.width / 2 - sourceRect.left - sourceRect.width / 2}px, ${targetRect.top + targetRect.height / 2 - sourceRect.top - sourceRect.height / 2}px) scale(.25)`;
            flyer.style.opacity = '0';
        });
        target.classList.remove('cart-bump');
        window.setTimeout(() => target.classList.add('cart-bump'), 420);
        window.setTimeout(() => {
            flyer.remove();
            target.classList.remove('cart-bump');
        }, 850);
    }

    function modalPresentation() {
        const key = document.querySelector('[data-modal-presentation]').value;
        return modalProduct.presentations.find(p => p.key === key) || modalProduct.presentations[0];
    }

    function updateModal() {
        const selected = modalPresentation();
        const max = Math.max(1, Math.floor(modalProduct.stock / selected.factor));
        modalQuantity = Math.min(modalQuantity, max);
        document.querySelector('[data-modal-quantity]').textContent = modalQuantity;
        document.querySelector('[data-modal-price]').textContent = money(finalPrice(selected.price) * modalQuantity);
        document.querySelector('[data-modal-plus]').disabled = modalQuantity >= max;
    }

    function updateDetailQuantity() {
        const purchase = document.querySelector('[data-detail-purchase]');
        if (!purchase) return;
        const add = purchase.querySelector('[data-add-product]');
        const presentationSelect = purchase.querySelector('[data-detail-presentation]');
        if (!add || !presentationSelect) return;
        const selectedKey = presentationSelect.value;
        const presentations = JSON.parse(add.dataset.presentations);
        const selected = presentations.find(item => item.key === selectedKey) || presentations[0];
        const max = Math.max(1, Math.floor(Number(add.dataset.stock) / selected.factor));
        detailQuantity = Math.max(1, Math.min(detailQuantity, max));
        const unitPrice = money(finalPrice(selected.price));
        const price = document.querySelector('[data-detail-price]');
        if (price) price.textContent = unitPrice;
        purchase.querySelector('[data-detail-quantity]').textContent = detailQuantity;
        purchase.querySelector('[data-detail-minus]').disabled = detailQuantity <= 1;
        purchase.querySelector('[data-detail-plus]').disabled = detailQuantity >= max;
    }

    function renderCart() {
        if (!itemsBox || !emptyBox || !summary) return;
        cart = cart.filter(item => item.presentations?.length && item.stock > 0);
        let total = 0;
        itemsBox.innerHTML = '';

        cart.forEach((item, index) => {
            const selected = presentation(item);
            const max = Math.floor(item.stock / selected.factor);
            item.quantity = Math.max(1, Math.min(item.quantity, max || 1));
            total += finalPrice(selected.price) * item.quantity;

            const row = document.createElement('div');
            row.className = 'cart-row';
            const picture = item.image
                ? `<img src="${escapeHtml(item.image)}" alt="">`
                : '<span class="cart-thumb"></span>';
            row.innerHTML = `${picture}
                <div class="cart-row-info">
                    <a class="cart-product-link" href="${escapeHtml(item.detailUrl || `/catalogo/producto/${encodeURIComponent(item.id)}`)}"
                        title="Ver detalles de ${escapeHtml(item.name)}">${escapeHtml(item.name)}</a>
                    <select data-presentation="${index}">
                        ${item.presentations.filter(p => p.factor <= item.stock).map(p =>
                            `<option value="${p.key}" ${p.key === selected.key ? 'selected' : ''}>${p.name} · ${p.factor} un.</option>`
                        ).join('')}
                    </select>
                    <div class="cart-row-controls">
                        <button type="button" data-minus="${index}" ${item.quantity <= 1 ? 'disabled' : ''}>−</button>
                        <b>${item.quantity}</b>
                        <button type="button" data-plus="${index}" ${item.quantity >= max ? 'disabled' : ''}>+</button>
                    </div>
                </div>
                <div class="cart-row-price">
                    <strong>S/ ${money(finalPrice(selected.price) * item.quantity)}</strong>
                    <button type="button" class="remove-product" data-remove="${index}"
                        aria-label="Eliminar producto" title="Eliminar producto">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m4 4v5m4-5v5"/>
                        </svg>
                    </button>
                </div>`;
            itemsBox.appendChild(row);
        });

        const productCount = new Set(cart.map(item => item.id)).size;
        document.querySelectorAll('[data-cart-count]').forEach(el => el.textContent = productCount);
        document.querySelectorAll('[data-cart-total]').forEach(el => el.textContent = money(total));
        document.querySelector('[data-cart-units]').textContent = productCount;
        emptyBox.hidden = cart.length > 0;
        summary.hidden = cart.length === 0;
        save();
    }

    document.addEventListener('click', event => {
        const card = event.target.closest('[data-product]');
        if (card && !event.target.closest('[data-add-product]')) {
            const detailLink = card.querySelector('.options-button[href]');
            if (detailLink && !event.target.closest('a, button')) {
                window.location.href = detailLink.href;
            }
            return;
        }
        if (event.target.closest('[data-close-product]')) closeProduct();
        const galleryButton = event.target.closest('[data-gallery-image]');
        if (galleryButton) {
            const modal = galleryButton.closest('[data-product-modal]');
            const mainImage = modal.querySelector('[data-modal-image] img');
            if (mainImage) mainImage.src = galleryButton.dataset.galleryImage;
            modal.querySelectorAll('[data-gallery-image]').forEach(button => button.classList.toggle('active', button === galleryButton));
        }
        if (event.target.closest('[data-modal-minus]') && modalQuantity > 1) {
            modalQuantity--;
            updateModal();
        }
        if (event.target.closest('[data-modal-plus]')) {
            modalQuantity++;
            updateModal();
        }
        if (event.target.closest('[data-modal-add]') && modalProduct) {
            const animationSource = document.querySelector('.modal-product-image');
            const selected = modalPresentation();
            const existing = cart.find(item => item.id === modalProduct.id);
            if (existing) {
                existing.presentation = selected.key;
                existing.quantity = Math.min(
                    existing.quantity + modalQuantity,
                    Math.floor(existing.stock / selected.factor)
                );
            }
            else cart.push({...modalProduct, presentation: selected.key, quantity: modalQuantity});
            renderCart();
            animateToCart(animationSource);
            closeProduct();
            return;
        }
        if (event.target.closest('[data-clear-filters]')) {
            category = 'all';
            if (searchInput) searchInput.value = '';
            document.querySelectorAll('[data-category]').forEach(el => el.classList.toggle('active', el.dataset.category === 'all'));
            filterProducts();
        }
        if (event.target.closest('[data-detail-minus]')) {
            detailQuantity = Math.max(1, detailQuantity - 1);
            updateDetailQuantity();
            return;
        }
        if (event.target.closest('[data-detail-plus]')) {
            detailQuantity++;
            updateDetailQuantity();
            return;
        }
        const add = event.target.closest('[data-add-product]');
        if (add) {
            const presentations = JSON.parse(add.dataset.presentations);
            const detailPurchase = add.closest('[data-detail-purchase]');
            const selectedKey = detailPurchase?.querySelector('[data-detail-presentation]')?.value
                || presentations[0].key;
            const requestedQuantity = detailPurchase ? detailQuantity : 1;
            const existing = cart.find(item => item.id === add.dataset.id);
            if (existing) {
                existing.presentation = selectedKey;
                const selected = presentation(existing);
                const max = Math.floor(existing.stock / selected.factor);
                existing.quantity = Math.min(existing.quantity + requestedQuantity, max);
            } else {
                cart.push({
                    id: add.dataset.id,
                    name: add.dataset.name,
                    detailUrl: add.dataset.detailUrl,
                    image: add.dataset.image,
                    stock: Number(add.dataset.stock),
                    presentations,
                    presentation: selectedKey,
                    quantity: requestedQuantity
                });
            }
            renderCart();
            animateToCart(add.closest('[data-product]')?.querySelector('.product-visual')
                || add.closest('[data-detail-product]')?.querySelector('.catalog-detail-main-image')
                || add);
            if (detailPurchase) {
                detailQuantity = 1;
                updateDetailQuantity();
            }
            return;
        }

        if (event.target.closest('[data-open-cart]')) openCart();
        if (event.target.closest('[data-close-cart]') || event.target.closest('[data-cart-overlay]')) closeCart();

        const remove = event.target.closest('[data-remove]');
        if (remove) cart.splice(Number(remove.dataset.remove), 1);
        const minus = event.target.closest('[data-minus]');
        if (minus) {
            const item = cart[Number(minus.dataset.minus)];
            item.quantity = Math.max(1, item.quantity - 1);
        }
        const plus = event.target.closest('[data-plus]');
        if (plus) {
            const item = cart[Number(plus.dataset.plus)];
            const selected = presentation(item);
            item.quantity = Math.min(item.quantity + 1, Math.floor(item.stock / selected.factor));
        }
        if (remove || minus || plus) renderCart();
    });

    document.addEventListener('change', event => {
        if (event.target.matches('[data-delivery-type]')) {
            const homeDelivery = event.target.value === 'domicilio';
            const addressField = document.querySelector('[data-address-field]');
            const addressInput = document.querySelector('[data-customer-address]');
            addressField.hidden = !homeDelivery;
            addressInput.required = homeDelivery;
            if (!homeDelivery) addressInput.value = '';
            return;
        }
        if (event.target.matches('[data-modal-presentation]')) {
            modalQuantity = 1;
            updateModal();
            return;
        }
        if (event.target.matches('[data-detail-presentation]')) {
            detailQuantity = 1;
            updateDetailQuantity();
            return;
        }
        if (!event.target.matches('[data-presentation]')) return;
        const item = cart[Number(event.target.dataset.presentation)];
        item.presentation = event.target.value;
        item.quantity = 1;
        renderCart();
    });

    document.querySelector('[data-send-order]')?.addEventListener('click', event => {
        const sendButton = event.currentTarget;
        const customer = {
            name: document.querySelector('[data-customer-name]').value.trim(),
            phone: document.querySelector('[data-customer-phone]').value.trim(),
            address: document.querySelector('[data-customer-address]').value.trim(),
            delivery: document.querySelector('[data-delivery-type]:checked').value
        };
        const error = document.querySelector('[data-form-error]');
        const needsAddress = customer.delivery === 'domicilio';
        if (!customer.name || !customer.phone || (needsAddress && !customer.address)) {
            error.hidden = false;
            document.querySelector('.customer-details').open = true;
            return;
        }
        error.hidden = true;
        sendButton.disabled = true;
        const originalButtonHtml = sendButton.innerHTML;
        sendButton.textContent = 'Preparando pedido...';

        let orderCode;
        try {
            // La petición es síncrona a propósito: conserva el gesto del clic para
            // que el enlace de WhatsApp vuelva a abrir directamente la app móvil.
            const request = new XMLHttpRequest();
            const orderUrl = data?.dataset.orderUrl || '/catalogo/pedidos';
            request.open('POST', orderUrl, false);
            request.setRequestHeader('Content-Type', 'application/json');
            request.setRequestHeader('Accept', 'application/json');
            request.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name="csrf-token"]')?.content || '');
            request.send(JSON.stringify({
                cliente: {
                    nombre: customer.name,
                    telefono: customer.phone,
                    entrega: customer.delivery,
                    direccion: customer.address
                },
                items: cart.map(item => ({
                    producto_id: Number(item.id),
                    presentacion: presentation(item).key,
                    cantidad: item.quantity
                }))
            }));
            const result = JSON.parse(request.responseText || '{}');
            if (request.status < 200 || request.status >= 300 || !result.success) {
                const validation = result.errors
                    ? Object.values(result.errors).flat().find(Boolean)
                    : null;
                throw new Error(validation || result.message || 'No se pudo registrar el pedido.');
            }
            orderCode = result.pedido.codigo;
        } catch (requestError) {
            sendButton.disabled = false;
            sendButton.innerHTML = originalButtonHtml;
            error.textContent = requestError.message || 'No se pudo registrar el pedido. Inténtalo nuevamente.';
            error.hidden = false;
            return;
        }

        const now = new Date();
        const orderDate = now.toLocaleString('es-PE', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
        const iconCart = '\u{1F6D2}';
        const iconReceipt = '\u{1F9FE}';
        const iconDate = '\u{1F4C5}';
        const iconUser = '\u{1F464}';
        const iconBox = '\u{1F4E6}';
        const iconItem = '\u{1F539}';
        const iconCash = '\u{1F4B5}';
        const iconCheck = '\u{2705}';

        const lines = cart.map(item => {
            const selected = presentation(item);
            const subtotal = finalPrice(selected.price) * item.quantity;
            return [
                `${iconItem} *${item.name}*`,
                `${item.quantity} × ${selected.name} (${selected.factor} un.)  *S/ ${money(subtotal)}*`
            ].join('\n');
        });
        const total = cart.reduce((sum, item) => sum + finalPrice(presentation(item).price) * item.quantity, 0);
        const businessName = (data?.dataset.business || 'Tienda').toUpperCase();
        const message = [
            `${iconCart} *NUEVO PEDIDO | ${businessName}*`,
            '━━━━━━━━━━━━━━━━━━',
            `${iconReceipt} *Pedido:* ${orderCode}`,
            `${iconDate} *Fecha:* ${orderDate}`,
            '',
            `${iconUser} *DATOS DEL CLIENTE*`,
            `• *Nombre:* ${customer.name}`,
            `• *Teléfono:* ${customer.phone}`,
            `• *Entrega:* ${needsAddress ? 'Entrega a domicilio' : 'Recoger en tienda'}`,
            needsAddress ? `• *Dirección:* ${customer.address}` : null,
            '',
            `${iconBox} *DETALLE DEL PEDIDO*`,
            '──────────────────',
            ...lines,
            '',
            `${iconCash} *TOTAL ESTIMADO: S/ ${money(total)}*`,
            igvPercent > 0 ? `• Precios incluyen IGV (${money(igvPercent)}%)` : null,
            '━━━━━━━━━━━━━━━━━━',
            '',
            `${iconCheck} Por favor, confirmar disponibilidad, forma de pago y método de entrega.`,
            '',
            `_Pedido generado desde el catálogo de ${data?.dataset.business || 'DIZANY'}._`
        ].filter(line => line !== null).join('\n');
        const targetPhone = data?.dataset.phone || '';
        window.open(`https://api.whatsapp.com/send?phone=${encodeURIComponent(targetPhone)}&text=${encodeURIComponent(message)}`, '_blank', 'noopener');
        cart = [];
        renderCart();
        closeCart();
        sendButton.disabled = false;
        sendButton.innerHTML = originalButtonHtml;
    });

    function normalizeSearch(value) {
        return String(value ?? '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLocaleLowerCase('es')
            .trim();
    }

    function filterProducts() {
        const rawTerm = searchInput?.value ?? '';
        const term = normalizeSearch(rawTerm);
        if (clearSearchButton) clearSearchButton.hidden = rawTerm.trim().length === 0;
        let visible = 0;
        products.forEach(product => {
            const show = (category === 'all' || product.dataset.category === category)
                && normalizeSearch(product.dataset.name).includes(term);
            product.hidden = !show;
            if (show) visible++;
        });
        const noResultsEl = document.getElementById('noResults');
        if (noResultsEl) noResultsEl.hidden = visible > 0;
    }

    searchInput?.addEventListener('input', filterProducts);
    clearSearchButton?.addEventListener('click', () => {
        if (!searchInput) return;
        searchInput.value = '';
        filterProducts();
        searchInput.focus();
    });

    const handleCategoryClick = event => {
        const button = event.target.closest('[data-category]');
        if (!button) return;
        category = button.dataset.category;
        document.querySelectorAll('[data-category]').forEach(el => el.classList.toggle('active', el.dataset.category === category));
        filterProducts();
        syncCategoryTriggerState();
        closeCategoriesMenu();
    };

    catalogSidebar?.addEventListener('click', handleCategoryClick);
    categoriesTrigger?.addEventListener('click', event => {
        event.stopPropagation();
        if (!categoriesPanel) return;
        const opening = categoriesPanel.hidden;
        categoriesPanel.hidden = !opening;
        categoriesTrigger.classList.toggle('is-open', opening);
        categoriesTrigger.setAttribute('aria-expanded', opening ? 'true' : 'false');
    });
    detailSelectTrigger?.addEventListener('click', event => {
        event.stopPropagation();
        if (!detailSelectMenu) return;
        const opening = detailSelectMenu.hidden;
        if (!opening) {
            closeDetailSelect();
            return;
        }
        detailSelectMenu.hidden = false;
        const rect = detailSelectTrigger.getBoundingClientRect();
        const cardRect = detailSelectBox?.closest('.catalog-detail-card')?.getBoundingClientRect();
        const bottomLimit = Math.min(window.innerHeight, cardRect ? cardRect.bottom : window.innerHeight);
        detailSelectMenu.classList.toggle('open-up', rect.bottom + detailSelectMenu.offsetHeight + 10 > bottomLimit);
        detailSelectBox?.classList.add('is-open');
        detailSelectTrigger.setAttribute('aria-expanded', 'true');
    });
    detailSelectMenu?.addEventListener('click', event => {
        const option = event.target.closest('[data-detail-select-option]');
        if (!option || option.disabled || !detailSelectNative) return;
        const nextValue = option.dataset.detailSelectOption;
        detailSelectNative.value = nextValue;
        if (detailSelectLabel) {
            detailSelectLabel.textContent = option.querySelector('.catalog-select2-option-text')?.textContent?.trim() || '';
        }
        detailSelectMenu.querySelectorAll('[data-detail-select-option]').forEach(item => {
            const active = item === option;
            item.classList.toggle('is-selected', active);
            item.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        detailSelectNative.dispatchEvent(new Event('change', { bubbles: true }));
        closeDetailSelect(true);
    });
    document.addEventListener('pointerdown', event => {
        if (categoriesDropdown && !categoriesDropdown.contains(event.target)) {
            closeCategoriesMenu();
        }
        if (detailSelectBox && !detailSelectBox.contains(event.target)) {
            closeDetailSelect();
        }
    });
    document.querySelectorAll('[data-detail-thumbnail]').forEach(button => {
        button.addEventListener('click', () => {
            const mainImage = document.querySelector('[data-detail-main-image]');
            if (!mainImage) return;
            mainImage.src = button.dataset.detailThumbnail;
            mainImage.parentElement?.style.setProperty('--product-image', `url("${button.dataset.detailThumbnail}")`);
            document.querySelectorAll('[data-detail-thumbnail]').forEach(item => {
                item.classList.toggle('active', item === button);
            });
        });
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            closeCategoriesMenu(Boolean(categoriesPanel?.contains(document.activeElement)));
            closeDetailSelect(Boolean(detailSelectMenu?.contains(document.activeElement)));
            closeCart();
            if (document.querySelector('[data-product-modal]')) closeProduct();
        }
    });
    const customerAddressInput = document.querySelector('[data-customer-address]');
    if (customerAddressInput) customerAddressInput.required = true;
    updateDetailQuantity();
    renderCart();
})();
