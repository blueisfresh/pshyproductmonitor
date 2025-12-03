<div class="panel">
    <h3><i class="icon icon-list"></i> {l s='Product Price Monitor List' mod='pshyproductmonitor'}</h3>

    {* Filter form (client-side) *}
    <form id="ppm-filter-form" class="form-inline" style="margin:10px 0;">
        <div class="form-group">
            <input id="ppm-filter-name" type="search" name="filter_name" class="form-control" placeholder="{l s='Product name' mod='pshyproductmonitor'}">
        </div>
        <div class="form-group" style="margin-left:8px;">
            <select id="ppm-filter-active" name="filter_has_active" class="form-control">
                <option value="any">{l s='Any special' mod='pshyproductmonitor'}</option>
                <option value="1">{l s='Has active special' mod='pshyproductmonitor'}</option>
                <option value="0">{l s='No active special' mod='pshyproductmonitor'}</option>
            </select>
        </div>
        <div class="form-group" style="margin-left:8px;">
            <input id="ppm-filter-minprice" type="number" step="0.01" min="0" placeholder="{l s='Min price' mod='pshyproductmonitor'}" class="form-control" style="width:110px;">
        </div>
        <div class="form-group" style="margin-left:8px;">
            <input id="ppm-filter-maxprice" type="number" step="0.01" min="0" placeholder="{l s='Max price' mod='pshyproductmonitor'}" class="form-control" style="width:110px;">
        </div>
        <button id="ppm-filter-reset" type="button" class="btn btn-default" style="margin-left:8px;">{l s='Reset' mod='pshyproductmonitor'}</button>
        <span id="ppm-filter-count" style="margin-left:10px; font-weight:500;"></span>
    </form>

    {if isset($products_list) && count($products_list) > 0}
    <table class="table" style="width: 100%;">
        <thead>
        <tr>
            <th>{l s='ID' mod='pshyproductmonitor'}</th>
            <th>{l s='Image' mod='pshyproductmonitor'}</th>
            <th>{l s='Product Name' mod='pshyproductmonitor'}</th>
            <th>{l s='Base Price' mod='pshyproductmonitor'}</th>
            <th>{l s='Current Price' mod='pshyproductmonitor'}</th>
            <th>{l s='French VAT (TVA)' mod='pshyproductmonitor'}</th>
            <th>{l s='Special Price Info' mod='pshyproductmonitor'}</th>
            <th>{l s='Last Specific Price' mod='pshyproductmonitor'}</th>
        </tr>
        </thead>
        <tbody>
        {foreach from=$products_list item='product'}
        <tr
            data-name="{$product.name|escape:'htmlall':'UTF-8'|lower}"
            data-current-price="{$product.current_effective_price_raw|floatval}"
            data-has-active="{$product.has_active_specific_price|intval}"
            data-vat="{$product.french_vat_amount|floatval}"
            data-edit-url="{$product.edit_url|escape:'htmlall':'UTF-8'}"
            style="cursor: pointer;"
        >
            <td>{$product.id_product}</td>
            <td><img src="{$product.image_url}" alt="{$product.name}" class="img-thumbnail" style="width: 50px; height: 50px;"></td>
            <td>{$product.name}</td>
                        <td>{displayPrice price=$product.base_price_raw}</td>
                        <td>{displayPrice price=$product.current_effective_price_raw}</td>
                        <td>{displayPrice price=$product.french_vat_amount} ({$product.french_vat_rate*100}%)</td>
                        <td>{$product.active_special_price_info}</td>
                        <td>
                            {if $product.last_specific_price_raw !== null}
                                {displayPrice price=$product.last_specific_price_raw} ({$product.last_specific_price_date})
                            {else}
                                {l s='N/A (no previous specific price)' mod='pshyproductmonitor'}
                            {/if}
                        </td>
                    </tr>
                {/foreach}
            </tbody>
        </table>
    {else}
        <p>{l s='No products found or no specific prices available.' mod='pshyproductmonitor'}</p>
    {/if}
</div>

<script>
(function () {
    // Simple debounce helper
    function debounce(fn, ms) {
        let t;
        return function () {
            const args = arguments;
            clearTimeout(t);
            t = setTimeout(function () { fn.apply(null, args); }, ms);
        };
    }

    const inputName = document.getElementById('ppm-filter-name');
    const selectActive = document.getElementById('ppm-filter-active');
    const inputMin = document.getElementById('ppm-filter-minprice');
    const inputMax = document.getElementById('ppm-filter-maxprice');
    const resetBtn = document.getElementById('ppm-filter-reset');
    const countEl = document.getElementById('ppm-filter-count');
    const table = document.querySelector('.panel table');
    if (!table) return;
    const rows = Array.from(table.querySelectorAll('tbody tr'));
    const resultsLabel = "{l s='results' mod='pshyproductmonitor' js=1}";

    function normalize(s) {
        return (s || '').toString().toLowerCase().trim();
    }

    function parseNumber(v) {
        if (v === null || v === undefined || v === '') return null;
        const n = parseFloat(v);
        return isNaN(n) ? null : n;
    }

    function applyFilter() {
        const nameFilter = normalize(inputName.value);
        const activeFilter = selectActive.value; // 'any' | '1' | '0'
        const minPrice = parseNumber(inputMin.value);
        const maxPrice = parseNumber(inputMax.value);

        let visibleCount = 0;

        rows.forEach(function (row) {
            const rowName = normalize(row.getAttribute('data-name'));
            const rowPrice = parseFloat(row.getAttribute('data-current-price')) || 0;
            const rowHasActive = row.getAttribute('data-has-active') === '1';

            let visible = true;

            if (nameFilter) {
                if (!rowName.includes(nameFilter)) visible = false;
            }

            if (activeFilter === '1' && !rowHasActive) visible = false;
            if (activeFilter === '0' && rowHasActive) visible = false;

            if (minPrice !== null && rowPrice < minPrice) visible = false;
            if (maxPrice !== null && rowPrice > maxPrice) visible = false;

            row.style.display = visible ? '' : 'none';
            if (visible) visibleCount++;
        });

        if (countEl) {
            countEl.textContent = visibleCount + ' ' + resultsLabel;
        }
    }

    const debouncedApply = debounce(applyFilter, 200);

    [inputName, selectActive, inputMin, inputMax].forEach(function (el) {
        if (el) el.addEventListener('input', debouncedApply);
        if (el && el.tagName === 'SELECT') el.addEventListener('change', debouncedApply);
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            inputName.value = '';
            selectActive.value = 'any';
            inputMin.value = '';
            inputMax.value = '';
            applyFilter();
        });
    }

    // Run once on load to set count
    applyFilter();
})();
</script>

<script>
(function () {
    const table = document.querySelector('.panel table');
    if (!table) return;
    const rows = Array.from(table.querySelectorAll('tbody tr'));
    rows.forEach(function (row) {
        row.addEventListener('click', function (e) {
            // Avoid intercepting clicks on links or buttons if added later
            if (e.target && (e.target.closest('a') || e.target.closest('button'))) return;
            const url = row.getAttribute('data-edit-url');
            if (url) {
                window.open(url, '_blank');
            }
        });
    });
})();
</script>