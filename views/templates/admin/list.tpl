<div class="panel">
    <h3><i class="icon icon-list"></i> {l s='Product Price Monitor List' mod='pshyproductmonitor'}</h3>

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
        <tr>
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