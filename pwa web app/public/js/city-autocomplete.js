document.addEventListener('DOMContentLoaded', () => {
    const source = document.getElementById('india-city-suggestions');
    if (!source) return;

    const cities = Array.from(source.options)
        .map(option => ({ name: option.value.trim(), state: option.label.trim() }))
        .filter(city => city.name);
    if (!cities.length) return;

    const normalize = value => value
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLocaleLowerCase()
        .trim();
    document.querySelectorAll('[data-city-autocomplete]').forEach((input, fieldIndex) => {
        input.removeAttribute('list');
        const wrapper = document.createElement('div');
        wrapper.className = 'city-autocomplete';
        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);

        const inputId = input.id || `city-autocomplete-input-${fieldIndex + 1}`;
        const menuId = `${inputId}-suggestions`;
        input.id = inputId;
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-haspopup', 'listbox');
        input.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-controls', menuId);

        const menu = document.createElement('div');
        menu.id = menuId;
        menu.className = 'city-autocomplete-menu';
        menu.hidden = true;
        menu.innerHTML = '<div class="city-autocomplete-options" role="listbox" aria-label="Indian cities"></div>';
        wrapper.appendChild(menu);

        const options = menu.querySelector('.city-autocomplete-options');
        let activeIndex = -1;
        let visibleCities = [];

        const close = () => {
            menu.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            activeIndex = -1;
        };

        const choose = city => {
            input.value = city.name;
            input.dispatchEvent(new Event('change', { bubbles: true }));
            close();
        };

        const setActive = index => {
            activeIndex = index;
            options.querySelectorAll('.city-autocomplete-option').forEach((option, optionIndex) => {
                const selected = optionIndex === activeIndex;
                option.classList.toggle('is-active', selected);
                option.setAttribute('aria-selected', selected ? 'true' : 'false');
            });

            const activeOption = options.querySelectorAll('.city-autocomplete-option')[activeIndex];
            if (activeOption) {
                input.setAttribute('aria-activedescendant', activeOption.id);
                activeOption.scrollIntoView({ block: 'nearest' });
            } else {
                input.removeAttribute('aria-activedescendant');
            }
        };

        const render = () => {
            const query = normalize(input.value);
            const matches = query
                ? cities.filter(city => normalize(city.name).includes(query) || normalize(city.state).includes(query))
                : cities;

            visibleCities = matches.slice(0, 12);
            activeIndex = -1;
            options.replaceChildren();
            input.removeAttribute('aria-activedescendant');
            if (!visibleCities.length) {
                const empty = document.createElement('div');
                empty.className = 'city-autocomplete-empty';
                empty.textContent = 'No matching cities';
                options.appendChild(empty);
            } else {
                visibleCities.forEach((city, index) => {
                    const option = document.createElement('button');
                    option.type = 'button';
                    option.id = `${menuId}-option-${index}`;
                    option.className = 'city-autocomplete-option';
                    option.setAttribute('role', 'option');
                    option.setAttribute('aria-selected', 'false');
                    option.innerHTML = '<span class="city-autocomplete-option-name"></span>';
                    option.querySelector('.city-autocomplete-option-name').textContent = city.name;
                    option.addEventListener('pointermove', () => setActive(index));
                    option.addEventListener('click', () => choose(city));
                    options.appendChild(option);
                });
            }

            menu.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        };

        input.addEventListener('focus', render);
        input.addEventListener('input', render);
        const dropdownTrigger = wrapper.querySelector('[data-city-dropdown-trigger]');
        dropdownTrigger?.addEventListener('pointerdown', event => event.preventDefault());
        dropdownTrigger?.addEventListener('click', () => {
            if (menu.hidden) {
                input.focus();
                render();
            } else {
                close();
                input.focus({ preventScroll: true });
            }
        });
        input.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !menu.hidden) {
                event.preventDefault();
                close();
                return;
            }

            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                if (menu.hidden) render();
                if (!visibleCities.length) return;
                const step = event.key === 'ArrowDown' ? 1 : -1;
                const nextIndex = activeIndex === -1
                    ? (step > 0 ? 0 : visibleCities.length - 1)
                    : (activeIndex + step + visibleCities.length) % visibleCities.length;
                setActive(nextIndex);
                return;
            }

            if (event.key === 'Enter' && !menu.hidden && activeIndex >= 0) {
                event.preventDefault();
                choose(visibleCities[activeIndex]);
            }
        });

        input.addEventListener('blur', () => window.setTimeout(close, 140));
        document.addEventListener('pointerdown', event => {
            if (!wrapper.contains(event.target)) close();
        });
    });
});
