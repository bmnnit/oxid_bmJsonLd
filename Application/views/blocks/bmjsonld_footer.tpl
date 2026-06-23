[{$smarty.block.parent}]
[{if $oView->getProduct()}]
  [{assign var="bmJsonLdProduct" value=$oView->getProduct()}]
  <script type="application/ld+json">
    [{$bmJsonLdProduct->getJsonLd()}]
  </script>
[{/if}]
<script type="application/ld+json">
[{$oViewConf->getShopJsonLd()}]
</script>
