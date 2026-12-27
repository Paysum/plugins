<a href="https://paysum.io/">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="https://paysum.io/brand/kit/paysum-logo-light.png">
    <img alt="Paysum" width="176" src="https://paysum.io/brand/kit/paysum-logo-dark.png">
  </picture>
</a>

# Paysum plugins

Each integration has its own repository with source code and setup instructions.

| Platform | Repository |
| --- | --- |
| WordPress | [Paysum/wordpress](https://github.com/Paysum/wordpress) |
| WooCommerce | [Paysum/woocommerce](https://github.com/Paysum/woocommerce) |
| Invision Community | [Paysum/invision](https://github.com/Paysum/invision) |
| Shopify | [Paysum/shopify](https://github.com/Paysum/shopify) |

WooCommerce supports full and partial refunds for Stripe payments. Enable the **Checkout** and **Checkout refunds** permissions on your store API key, then open a paid order in WooCommerce and choose **Refund via Paysum**. Review pending refunds in Stripe before retrying from WooCommerce. Payments made through other providers need to be refunded using that provider, then recorded in WooCommerce.

[![Paysum hosted checkout showing the payment methods and order summary](docs/hosted-checkout.webp)](https://paysum.io/features/payments)

The [Claude Code plugin](claude/README.md) is maintained in this repository. It includes five [merchant workflows](claude/README.md#workflows) for sales, orders, stock, coupons and theme previews.

This repository also holds the original preview release. Use the repositories above for new installs.
