document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('click', (event) => {
      if (!confirm(el.getAttribute('data-confirm') || 'Are you sure?')) event.preventDefault();
    });
  });

  document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
    toggle.addEventListener('click', () => {
      const inputWrap = toggle.closest('.login-input-wrap, .vendor-register-field, .customer-register-field');
      const input = inputWrap ? inputWrap.querySelector('input[type="password"], input[type="text"]') : null;
      if (!input) return;
      const visible = input.type === 'password';
      input.type = visible ? 'text' : 'password';
      toggle.setAttribute('aria-pressed', visible ? 'true' : 'false');
      toggle.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
      const icon = toggle.querySelector('i');
      if (icon) icon.className = visible ? 'bi bi-eye-fill' : 'bi bi-eye-slash-fill';
    });
  });

  const customerRegistrationForm = document.querySelector('.customer-register-card');
  const salesPartnerTerms = document.querySelector('#sales-partner-terms-dialog');
  if (customerRegistrationForm && salesPartnerTerms && typeof salesPartnerTerms.showModal === 'function') {
    const formSide = document.querySelector('[data-registration-form-side]');
    const consent = salesPartnerTerms.querySelector('[data-sales-partner-consent]');
    const confirmButton = salesPartnerTerms.querySelector('[data-sales-partner-confirm]');
    const acceptance = customerRegistrationForm.querySelector('[name="accepted_sales_partner_terms"]');

    if (formSide && acceptance && consent && confirmButton) {
      salesPartnerTerms.showModal();
      consent.addEventListener('change', () => {
        confirmButton.disabled = !consent.checked;
      });
      salesPartnerTerms.addEventListener('cancel', (event) => {
        event.preventDefault();
      });
      confirmButton.addEventListener('click', () => {
        if (!consent.checked) return;
        acceptance.value = '1';
        formSide.hidden = false;
        salesPartnerTerms.close();
        customerRegistrationForm.querySelector('[name="full_name"]')?.focus();
      });
    }

    document.querySelectorAll('[data-support-chat]').forEach((chat) => {
      const launcher = chat.querySelector('[data-support-open]');
      const panel = chat.querySelector('[data-support-panel]');
      const closeButton = chat.querySelector('[data-support-close]');
      const transcript = chat.querySelector('[data-support-transcript]');
      const welcome = chat.querySelector('[data-support-welcome]');
      const form = chat.querySelector('[data-support-form]');
      const input = chat.querySelector('[data-support-input]');
      const consent = chat.querySelector('[data-support-consent]');
      const sendButton = chat.querySelector('[data-support-send]');
      const errorMessage = chat.querySelector('[data-support-error]');
      const status = chat.querySelector('[data-support-status]');
      const visitorName = chat.querySelector('[data-support-name]');
      const visitorEmail = chat.querySelector('[data-support-email]');
      if (!launcher || !panel || !transcript || !form || !input || !consent || !sendButton || !errorMessage || !status) return;

      let lastMessageId = 0;
      let pollTimer;
      let loadingMessages = false;
      const setError = (message) => {
        errorMessage.textContent = message;
        errorMessage.hidden = !message;
      };
      const updateStatus = (conversationStatus) => {
        status.textContent = conversationStatus === 'needs_human'
          ? 'Sent to our support team · Replies appear here'
          : conversationStatus === 'resolved'
            ? 'Resolved · Send a new message to reopen'
            : 'AI assistant · Human help available';
      };
      const renderMessages = (messages) => {
        if (!Array.isArray(messages) || messages.length === 0) return;
        welcome?.remove();
        messages.forEach((message) => {
          const id = Number(message.id);
          if (!Number.isInteger(id) || id <= lastMessageId) return;
          lastMessageId = id;
          const article = document.createElement('article');
          article.className = `public-support-message message-${message.sender_type}`;
          const sender = document.createElement('strong');
          sender.textContent = message.sender_type === 'visitor' ? 'You'
            : message.sender_type === 'admin' ? 'Support team' : 'AI assistant';
          const text = document.createElement('p');
          text.textContent = message.content;
          const time = document.createElement('time');
          const parsedDate = new Date(String(message.created_at).replace(' ', 'T'));
          time.textContent = Number.isNaN(parsedDate.getTime()) ? '' : parsedDate.toLocaleTimeString([], {hour: 'numeric', minute: '2-digit'});
          article.append(sender, text, time);
          transcript.append(article);
        });
        transcript.scrollTop = transcript.scrollHeight;
      };
      const loadMessages = async () => {
        if (loadingMessages) return;
        loadingMessages = true;
        try {
          const response = await fetch(`${chat.dataset.messagesUrl}?after=${lastMessageId}`, {
            headers: {'Accept': 'application/json'},
            credentials: 'same-origin',
            cache: 'no-store',
          });
          const result = await response.json();
          if (!response.ok) throw new Error(result.error || 'Could not load support messages.');
          renderMessages(result.messages);
          updateStatus(result.status);
          setError('');
        } catch (error) {
          setError(error instanceof Error ? error.message : 'Could not connect to support.');
        } finally {
          loadingMessages = false;
        }
      };

      consent.addEventListener('change', () => {
        sendButton.disabled = !consent.checked;
      });
      launcher.addEventListener('click', () => {
        panel.hidden = false;
        launcher.setAttribute('aria-expanded', 'true');
        input.focus();
        loadMessages();
        if (!pollTimer) pollTimer = window.setInterval(loadMessages, 7000);
      });
      const closePanel = () => {
        panel.hidden = true;
        launcher.setAttribute('aria-expanded', 'false');
        if (pollTimer) {
          window.clearInterval(pollTimer);
          pollTimer = undefined;
        }
      };
      closeButton?.addEventListener('click', closePanel);

      form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const message = input.value.trim();
        if (!message || !consent.checked) return;
        setError('');
        sendButton.disabled = true;
        const payload = new FormData(form);
        payload.set('message', message);
        payload.set('ai_consent', '1');
        payload.set('visitor_name', visitorName?.value.trim() || '');
        payload.set('visitor_email', visitorEmail?.value.trim() || '');
        try {
          const response = await fetch(chat.dataset.sendUrl, {
            method: 'POST',
            headers: {'Accept': 'application/json'},
            credentials: 'same-origin',
            body: payload,
          });
          const result = await response.json();
          if (!response.ok) throw new Error(result.error || 'Your message could not be sent.');
          renderMessages(result.messages);
          updateStatus(result.status);
          input.value = '';
        } catch (error) {
          setError(error instanceof Error ? error.message : 'Your message could not be sent.');
        } finally {
          sendButton.disabled = !consent.checked;
        }
      });
      input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey) {
          event.preventDefault();
          if (!sendButton.disabled) form.requestSubmit();
        }
      });
    });

    customerRegistrationForm.addEventListener('submit', (event) => {
      if (acceptance && acceptance.value === '1') return;
      event.preventDefault();
      if (!salesPartnerTerms.open) salesPartnerTerms.showModal();
    });
  }

  document.querySelectorAll('[data-copy-store-link]').forEach((button) => {
    button.addEventListener('click', async () => {
      const input = button.closest('.customer-store-share')?.querySelector('[data-store-link]');
      const confirmation = button.closest('.customer-store-share')?.querySelector('[data-copy-confirmation]');
      if (!input || !confirmation) return;
      try {
        await navigator.clipboard.writeText(input.value);
        confirmation.textContent = 'Link copied.';
        confirmation.classList.remove('d-none', 'text-danger');
        confirmation.classList.add('text-success');
      } catch (error) {
        confirmation.textContent = 'Could not copy automatically. Select and copy the link above.';
        confirmation.classList.remove('d-none', 'text-success');
        confirmation.classList.add('text-danger');
      }
    });
  });

  document.querySelectorAll('[data-store-cart-drawer]').forEach((drawer) => {
    const trigger = document.querySelector('[data-store-cart-trigger]');
    if (!trigger || typeof drawer.showModal !== 'function') return;

    trigger.setAttribute('aria-expanded', 'false');
    trigger.addEventListener('click', () => {
      if (!drawer.open) drawer.showModal();
      trigger.setAttribute('aria-expanded', 'true');
    });
    drawer.addEventListener('close', () => trigger.setAttribute('aria-expanded', 'false'));
    drawer.addEventListener('click', (event) => {
      if (event.target === drawer) drawer.close();
    });
    drawer.querySelectorAll('[data-store-cart-close]').forEach((button) => {
      button.addEventListener('click', () => drawer.close());
    });
    drawer.addEventListener('cancel', () => trigger.setAttribute('aria-expanded', 'false'));
    if (drawer.dataset.openOnLoad === 'true') trigger.click();
  });

  document.querySelectorAll('[data-customer-shared-products]').forEach((store) => {
    const searchInput = store.querySelector('[data-store-search]');
    const categoryButtons = Array.from(store.querySelectorAll('[data-store-category-filter]'));
    const resetButton = store.querySelector('[data-store-filter-reset]');
    const resultCount = store.querySelector('[data-store-results-count]');
    const emptyState = store.querySelector('[data-store-filter-empty]');
    const products = Array.from(store.querySelectorAll('[data-store-product]'));
    if (!searchInput || !categoryButtons.length || !resetButton || !resultCount || !emptyState) return;

    let activeCategory = 'all';
    const updateProducts = () => {
      const query = searchInput.value.trim().toLocaleLowerCase();
      let visibleCount = 0;
      products.forEach((product) => {
        const category = (product.dataset.category || '').toLocaleLowerCase();
        const text = (product.dataset.search || '').toLocaleLowerCase();
        const matches = (activeCategory === 'all' || category === activeCategory.toLocaleLowerCase())
          && (!query || text.includes(query));
        product.hidden = !matches;
        if (matches) visibleCount += 1;
      });
      resultCount.textContent = `${visibleCount} ${visibleCount === 1 ? 'product' : 'products'}`;
      emptyState.hidden = visibleCount > 0;
    };

    categoryButtons.forEach((button) => {
      button.addEventListener('click', () => {
        activeCategory = button.dataset.storeCategoryFilter || 'all';
        categoryButtons.forEach((item) => {
          const isActive = item === button;
          item.classList.toggle('is-active', isActive);
          item.setAttribute('aria-pressed', String(isActive));
        });
        updateProducts();
      });
    });
    searchInput.addEventListener('input', updateProducts);
    resetButton.addEventListener('click', () => {
      searchInput.value = '';
      activeCategory = 'all';
      categoryButtons.forEach((button) => {
        const isActive = button.dataset.storeCategoryFilter === 'all';
        button.classList.toggle('is-active', isActive);
        button.setAttribute('aria-pressed', String(isActive));
      });
      updateProducts();
      searchInput.focus();
    });
    updateProducts();
  });

  document.querySelectorAll('.customer-store-catalog form[method="post"]').forEach((form) => {
    const selectionCount = form.querySelector('[data-store-selection-count]');
    const selectionMessage = form.querySelector('[data-store-selection-message]');
    const saveButton = form.querySelector('[data-store-save-button]');
    if (!selectionCount || !selectionMessage || !saveButton) return;

    const updateSelectionCount = () => {
      const hiddenCount = form.querySelectorAll('input[type="hidden"][name="product_ids[]"]').length;
      const checkedBoxes = form.querySelectorAll('input[type="checkbox"][name="product_ids[]"]:checked');
      const count = hiddenCount + checkedBoxes.length;
      selectionCount.textContent = String(count);
      saveButton.disabled = count > 100;
      selectionMessage.classList.toggle('text-danger', count > 100);
      selectionMessage.classList.toggle('text-secondary', count <= 100);
      form.querySelectorAll('.customer-store-product').forEach((card) => {
        const checkbox = card.querySelector('input[type="checkbox"]');
        card.classList.toggle('is-selected', Boolean(checkbox && checkbox.checked));
      });
    };

    form.addEventListener('change', updateSelectionCount);
    updateSelectionCount();
  });

  document.querySelectorAll('[data-store-carousel]').forEach((carousel) => {
    const slides = Array.from(carousel.querySelectorAll('[data-store-slide]'));
    const dots = Array.from(carousel.querySelectorAll('[data-store-slide-to]'));
    const previous = carousel.querySelector('[data-store-slide-prev]');
    const next = carousel.querySelector('[data-store-slide-next]');
    if (slides.length < 2 || !previous || !next || dots.length !== slides.length) return;

    let activeIndex = slides.findIndex((slide) => slide.classList.contains('is-active'));
    if (activeIndex < 0) activeIndex = 0;
    let timer;

    const showSlide = (index) => {
      activeIndex = (index + slides.length) % slides.length;
      slides.forEach((slide, slideIndex) => {
        const active = slideIndex === activeIndex;
        slide.classList.toggle('is-active', active);
        slide.setAttribute('aria-hidden', String(!active));
        dots[slideIndex].classList.toggle('is-active', active);
        if (active) dots[slideIndex].setAttribute('aria-current', 'true');
        else dots[slideIndex].removeAttribute('aria-current');
      });
    };

    const stopTimer = () => window.clearInterval(timer);
    const startTimer = () => {
      stopTimer();
      if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        timer = window.setInterval(() => showSlide(activeIndex + 1), 6000);
      }
    };

    previous.addEventListener('click', () => { showSlide(activeIndex - 1); startTimer(); });
    next.addEventListener('click', () => { showSlide(activeIndex + 1); startTimer(); });
    dots.forEach((dot, index) => dot.addEventListener('click', () => { showSlide(index); startTimer(); }));
    carousel.addEventListener('mouseenter', stopTimer);
    carousel.addEventListener('mouseleave', startTimer);
    carousel.addEventListener('focusin', stopTimer);
    carousel.addEventListener('focusout', (event) => {
      if (!carousel.contains(event.relatedTarget)) startTimer();
    });
    startTimer();
  });

  const zoomDialog = document.querySelector('.product-zoom-dialog');
  const zoomImage = zoomDialog ? zoomDialog.querySelector('[data-zoom-image]') : null;
  if (zoomDialog && zoomImage) {
    document.querySelectorAll('[data-image-zoom]').forEach((trigger) => {
      trigger.addEventListener('click', () => {
        zoomImage.src = trigger.getAttribute('data-image-src') || '';
        zoomImage.alt = trigger.getAttribute('data-image-alt') || '';
        zoomDialog.showModal();
      });
    });
    const closeButton = zoomDialog.querySelector('[data-close-zoom]');
    if (closeButton) closeButton.addEventListener('click', () => zoomDialog.close());
    zoomDialog.addEventListener('click', (event) => {
      if (event.target === zoomDialog) zoomDialog.close();
    });
  }

  const locationForm = document.querySelector('[data-global-location-form]');
  if (locationForm) {
    const countrySelect = locationForm.querySelector('#country_code');
    const regionSelect = locationForm.querySelector('#district');
    const citySelect = locationForm.querySelector('#city');
    const customRegion = locationForm.querySelector('#district_custom');
    const customCity = locationForm.querySelector('#city_custom');
    const status = locationForm.querySelector('#location_status');
    const submitButton = locationForm.querySelector('#checkout-submit');
    const locationBase = locationForm.getAttribute('data-location-base');
    let regions = [];
    let requestId = 0;

    const setOptions = (select, placeholder, values) => {
      select.replaceChildren(new Option(placeholder, ''));
      values.forEach((value) => {
        if (typeof value === 'string') {
          select.add(new Option(value, value));
        } else {
          select.add(new Option(value.label, value.value));
        }
      });
      select.add(new Option('Other / not listed', '__other'));
    };

    const updateCustomInput = (select, input) => {
      const isOther = select.value === '__other';
      input.classList.toggle('d-none', !isOther);
      input.required = isOther;
      select.required = !isOther;
      if (!isOther) input.value = '';
    };

    const populateCities = () => {
      const selectedRegion = regionSelect.value;
      customCity.value = '';
      customCity.classList.add('d-none');
      customCity.required = false;
      if (!selectedRegion) {
        setOptions(citySelect, 'Select a district or region first', []);
        citySelect.disabled = true;
        return;
      }

      const region = regions.find((item) => item.id === selectedRegion);
      setOptions(citySelect, 'Select a city or town', region ? region.cities : []);
      citySelect.disabled = false;
      updateCustomInput(citySelect, customCity);
    };

    const loadCountryLocations = async () => {
      const selectedRequest = ++requestId;
      regions = [];
      setOptions(regionSelect, 'Loading districts and regions…', []);
      setOptions(citySelect, 'Select a district or region first', []);
      regionSelect.disabled = true;
      citySelect.disabled = true;
      regionSelect.required = true;
      citySelect.required = true;
      customRegion.value = '';
      customCity.value = '';
      customRegion.classList.add('d-none');
      customCity.classList.add('d-none');
      customRegion.required = false;
      customCity.required = false;
      status.textContent = '';
      submitButton.disabled = true;

      if (!countrySelect.value) {
        setOptions(regionSelect, 'Select a country first', []);
        return;
      }

      try {
        const response = await fetch(`${locationBase}/${encodeURIComponent(countrySelect.value)}.json`, {
          headers: { Accept: 'application/json' }
        });
        if (!response.ok) throw new Error(`Location data request failed (${response.status}).`);
        const data = await response.json();
        if (!Array.isArray(data)) throw new Error('Location data has an invalid format.');
        if (selectedRequest !== requestId) return;

        regions = data;
        setOptions(regionSelect, 'Select a district or region', regions.map((item) => ({
          value: item.id,
          label: item.parent_name ? `${item.name} — ${item.parent_name}` : item.name
        })));
        regionSelect.disabled = false;
        submitButton.disabled = false;
        if (!regions.length) {
          status.textContent = 'No preset locations are available for this country. Choose “Other / not listed” to enter the address manually.';
        }
      } catch (error) {
        if (selectedRequest !== requestId) return;
        console.error('Could not load bundled checkout location data.', error);
        regions = [];
        setOptions(regionSelect, 'Select a district or region', []);
        regionSelect.disabled = false;
        submitButton.disabled = false;
        status.textContent = 'Location data could not be loaded. Choose “Other / not listed” and enter the district/region and city manually.';
      }
    };

    regionSelect.addEventListener('change', () => {
      updateCustomInput(regionSelect, customRegion);
      populateCities();
    });
    citySelect.addEventListener('change', () => updateCustomInput(citySelect, customCity));
    countrySelect.addEventListener('change', loadCountryLocations);
    loadCountryLocations();
  }
});
