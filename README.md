# Payment Gateway Aggregator (Laravel-style, PHP 8.2+)

> هدف: مدیریت چند درگاه پرداخت با مسیریابی هوشمند، failover، circuit breaker، idempotency، refund امن و گزارش‌گیری.

## Gateways & Limits

- Gateway A: `50,000 <= amount < 500,000` IRT
- Gateway B: `500,000 <= amount < 5,000,000` IRT
- Gateway C: `5,000,000 <= amount < 100,000,000` IRT
- زیر `50,000` IRT مجاز نیست.

## Core Behaviors

1. **Smart Routing**
   - انتخاب خودکار درگاه بر اساس مبلغ
   - Failover بین درگاه‌های واجد شرایط
   - Circuit Breaker:
     - 3 خطای متوالی => غیرفعال 5 دقیقه
     - اگر 15 دقیقه غیرفعال بماند => قابلیت Alert

2. **Transaction Management**
   - وضعیت‌ها: `initiated -> pending -> success/failed -> refunded`
   - Verification از callback
   - Idempotency با `idempotency_key`

3. **Refund**
   - full / partial
   - فقط روی تراکنش موفق تا 72 ساعت
   - مجموع refund از مبلغ اصلی بیشتر نشود
   - قفل همزمانی (`withLock`) برای جلوگیری از race condition

4. **Reporting**
   - خلاصه تراکنش بر اساس gateway و status
   - Success rate هر gateway

## Simple Architecture Diagram

```mermaid
flowchart LR
  API[API / Controller Layer] --> TS[TransactionService]
  API --> RS[RefundService]
  API --> RPS[ReportingService]
  TS --> PGM[PaymentGatewayManager]
  RS --> PGM
  PGM --> CB[CircuitBreakerService]
  PGM --> GA[GatewayA Mock]
  PGM --> GB[GatewayB Mock]
  PGM --> GC[GatewayC Mock]
  TS --> TR[(TransactionRepository)]
  RS --> TR
  TS --> LOG[Structured TransactionLogger]
  RS --> LOG
```

## Folder Structure

```text
app/
  Contracts/
  DTOs/
  Enums/
  Exceptions/
  Logging/
  Services/
    Gateways/
tests/
  Support/
  run.php
```

## Run Checks

```bash
composer dump-autoload
php tests/run.php
```

## Note about Laravel 12 runtime

به‌دلیل محدودیت شبکه محیط اجرا، نصب کامل اسکلت Laravel 12 از Packagist/GitHub ممکن نبود.
کد به‌صورت Laravel-style (namespace, service-oriented, extensible architecture) پیاده شده تا مستقیم قابل انتقال به پروژه Laravel 12 باشد.
