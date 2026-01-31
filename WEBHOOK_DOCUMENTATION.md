# Payment Webhook Documentation

## Overview

The SchoolHub SaaS platform integrates with M-Pesa and Bank APIs to automatically process and reconcile payments. This document provides comprehensive details on webhook handling, duplicate prevention, and payment reconciliation.

## Architecture

### Payment Flow

```
Payment Gateway (M-Pesa/Bank)
        ↓
Webhook Endpoint (PaymentWebhookController)
        ↓
Duplicate Detection Service
        ↓
Payment Processing & Reconciliation
        ↓
Database & Ledger Update
```

## M-Pesa Integration

### 1. STK Push Callback

**Endpoint:** `POST /webhooks/mpesa/stk-callback`

**Trigger:** After user enters M-Pesa PIN for STK push payment

**Request Format:**
```json
{
  "Body": {
    "stkCallback": {
      "MerchantRequestID": "16813-1590513-1",
      "CheckoutRequestID": "ws_CO_DMZ_123456789",
      "ResultCode": 0,
      "ResultDesc": "The service request has been processed successfully.",
      "CallbackMetadata": {
        "Item": [
          {
            "Name": "Amount",
            "Value": 1000
          },
          {
            "Name": "MpesaReceiptNumber",
            "Value": "LHG31H500211"
          },
          {
            "Name": "TransactionDate",
            "Value": 20191122063845
          },
          {
            "Name": "PhoneNumber",
            "Value": 254708374149
          }
        ]
      },
      "AccountReference": "ADM-12345"
    }
  }
}
```

**Processing Logic:**
1. Verify webhook signature using Safaricom public key
2. Check for duplicate transaction using transaction ID
3. Extract payment data (amount, receipt number, date, phone)
4. Find student by admission number (AccountReference)
5. Create payment record with status "completed"
6. Update invoice status if fully paid
7. Create ledger entry
8. Record transaction for duplicate detection

**Response:**
```json
{
  "ResultCode": 0,
  "ResultDesc": "Success"
}
```

### 2. C2B Validation

**Endpoint:** `POST /webhooks/mpesa/c2b-validation`

**Trigger:** Before processing Customer-to-Business payment

**Request Format:**
```json
{
  "TransactionType": "Pay Bills Online",
  "TransID": "LHG31H500211",
  "TransTime": 20191122063845,
  "TransAmount": 1000,
  "BusinessShortCode": 174379,
  "BillRefNumber": "ADM-12345",
  "InvoiceNumber": "",
  "OrgAccountBalance": 49297.00,
  "ThirdPartyTransID": "",
  "MSISDN": 254708374149,
  "FirstName": "John"
}
```

**Processing Logic:**
1. Validate payment reference format
2. Check if student exists
3. Check for duplicate transaction
4. Return validation result

**Response (Valid):**
```json
{
  "ResultCode": 0,
  "ResultDesc": "Valid"
}
```

**Response (Invalid):**
```json
{
  "ResultCode": 1,
  "ResultDesc": "Invalid reference number"
}
```

### 3. C2B Confirmation

**Endpoint:** `POST /webhooks/mpesa/c2b-confirmation`

**Trigger:** After successful C2B payment

**Request Format:**
```json
{
  "TransactionType": "Pay Bills Online",
  "TransID": "LHG31H500211",
  "TransTime": 20191122063845,
  "TransAmount": 1000,
  "BusinessShortCode": 174379,
  "BillRefNumber": "ADM-12345",
  "InvoiceNumber": "",
  "OrgAccountBalance": 49297.00,
  "ThirdPartyTransID": "",
  "MSISDN": 254708374149,
  "FirstName": "John"
}
```

**Processing Logic:**
1. Check for duplicate transaction
2. Extract payment data
3. Process payment (same as STK callback)
4. Update invoice and ledger

## Bank API Integration

### Bank Payment Notification

**Endpoint:** `POST /webhooks/bank/payment-notification`

**Trigger:** When bank transfer is received

**Request Format:**
```json
{
  "transaction_reference": "BANK-TXN-20240131-001",
  "status": "SUCCESS",
  "amount": 50000,
  "currency": "KES",
  "payment_date": "2024-01-31T10:30:00Z",
  "reference_number": "ADM-12345",
  "bank_code": "EQBL",
  "bank_name": "Equity Bank",
  "account_number": "0123456789",
  "sender_name": "John Doe",
  "sender_account": "9876543210"
}
```

**Processing Logic:**
1. Verify webhook signature using bank secret key
2. Check payment status (must be SUCCESS)
3. Check for duplicate transaction
4. Extract payment data
5. Find student by reference number
6. Create payment record
7. Update invoice and ledger
8. Record transaction for duplicate detection

**Response:**
```json
{
  "status": "success"
}
```

## Duplicate Detection

### Detection Methods

The system uses multiple detection methods to prevent duplicate transactions:

#### 1. Cache-Based Detection (Fastest)
- Stores transaction IDs in Redis cache for 24 hours
- Provides immediate duplicate detection
- Fastest method for high-volume processing

#### 2. Database-Based Detection (Most Reliable)
- Checks if transaction ID already exists in payments table
- Verifies payment status is not "failed"
- Source of truth for all transactions

#### 3. Similarity Detection (Fraud Prevention)
- Detects multiple transactions from same phone/account in short time
- Identifies suspicious patterns
- Helps prevent fraud

### Implementation

```php
// Check if transaction is duplicate
if ($this->duplicateDetectionService->isDuplicate($transactionId, 'mpesa')) {
    Log::warning('Duplicate transaction prevented', [
        'transaction_id' => $transactionId,
    ]);
    return response()->json(['status' => 'success']); // Return success to prevent retries
}

// Process payment
$this->processMpesaPayment($paymentData);

// Record transaction for future duplicate detection
$this->duplicateDetectionService->recordTransaction(
    $transactionId,
    'mpesa',
    $payment->id
);
```

## Payment Reconciliation

### Real-Time Reconciliation

Payments are reconciled immediately when webhook is received:

1. **Transaction Verification**
   - Verify transaction ID exists
   - Verify amount is positive
   - Verify payment date is valid

2. **Student Verification**
   - Extract student ID from reference
   - Verify student exists in database
   - Verify student belongs to correct tenant

3. **Invoice Matching**
   - Find unpaid invoice for student
   - Match by due date (oldest first)
   - Create payment record linked to invoice

4. **Status Update**
   - Mark payment as "completed"
   - Update invoice status if fully paid
   - Create ledger entry for accounting

5. **Duplicate Recording**
   - Store transaction ID in cache
   - Record in database for audit trail

### Periodic Reconciliation

A scheduled task can verify pending payments:

```php
// Run daily to reconcile pending payments
$this->reconcilePendingPayments();
```

This checks:
- Payments pending for more than 24 hours
- Verifies status with payment gateway
- Updates payment status accordingly

## Error Handling

### Webhook Errors

All webhook errors are logged and handled gracefully:

```php
try {
    // Process webhook
    $this->processMpesaPayment($paymentData);
} catch (\Exception $e) {
    Log::error('Webhook processing error', [
        'exception' => $e,
        'payment_data' => $paymentData,
    ]);
    
    // Return success to prevent retries
    return response()->json(['status' => 'success']);
}
```

### Signature Verification Failures

If signature verification fails:
1. Log warning with details
2. Return 401 Unauthorized
3. Do not process payment
4. Webhook will be retried by gateway

### Invalid Reference Numbers

If student cannot be found:
1. Log error with reference details
2. Create payment record with status "pending"
3. Manual review required
4. Alert admin for investigation

## Configuration

### Environment Variables

```env
# M-Pesa Configuration
MPESA_CONSUMER_KEY=your_consumer_key
MPESA_CONSUMER_SECRET=your_consumer_secret
MPESA_SHORTCODE=174379
MPESA_PASSKEY=your_passkey
MPESA_PUBLIC_KEY=your_public_key

# Bank Configuration
BANK_API_KEY=your_bank_api_key
BANK_SECRET_KEY=your_bank_secret_key
BANK_WEBHOOK_URL=https://yourdomain.com/webhooks/bank/payment-notification

# Stripe Configuration (Optional)
STRIPE_PUBLIC_KEY=your_stripe_public_key
STRIPE_SECRET_KEY=your_stripe_secret_key
STRIPE_WEBHOOK_SECRET=your_webhook_secret
```

### Routes Registration

Add webhook routes to `routes/api.php`:

```php
require base_path('routes/webhooks.php');
```

## Testing

### Test M-Pesa Webhook

```bash
curl -X POST http://localhost:8000/webhooks/mpesa/stk-callback \
  -H "Content-Type: application/json" \
  -d '{
    "Body": {
      "stkCallback": {
        "MerchantRequestID": "test-123",
        "CheckoutRequestID": "test-456",
        "ResultCode": 0,
        "ResultDesc": "Success",
        "CallbackMetadata": {
          "Item": [
            {"Name": "Amount", "Value": 1000},
            {"Name": "MpesaReceiptNumber", "Value": "TEST123"},
            {"Name": "TransactionDate", "Value": "20240131103000"},
            {"Name": "PhoneNumber", "Value": "254708374149"}
          ]
        },
        "AccountReference": "ADM-12345"
      }
    }
  }'
```

### Test Bank Webhook

```bash
curl -X POST http://localhost:8000/webhooks/bank/payment-notification \
  -H "Content-Type: application/json" \
  -d '{
    "transaction_reference": "BANK-TEST-001",
    "status": "SUCCESS",
    "amount": 50000,
    "currency": "KES",
    "payment_date": "2024-01-31T10:30:00Z",
    "reference_number": "ADM-12345",
    "bank_code": "EQBL",
    "bank_name": "Equity Bank",
    "account_number": "0123456789"
  }'
```

## Monitoring & Logging

### Log Files

All webhook activities are logged to:
- `storage/logs/laravel.log` - General application logs
- `storage/logs/payments.log` - Payment-specific logs

### Monitoring Metrics

Monitor these metrics for system health:

1. **Payment Success Rate**
   - Target: > 95%
   - Alert if < 90%

2. **Duplicate Detection Rate**
   - Normal: 0-1% of transactions
   - Alert if > 5%

3. **Webhook Response Time**
   - Target: < 500ms
   - Alert if > 1000ms

4. **Failed Webhooks**
   - Target: 0 failures
   - Alert if any failures

## Best Practices

1. **Always verify webhook signatures** - Prevents unauthorized requests
2. **Use idempotent operations** - Safe to retry failed webhooks
3. **Log all transactions** - For audit trail and debugging
4. **Reconcile regularly** - Catch any missed payments
5. **Monitor error rates** - Detect issues early
6. **Test in staging** - Before deploying to production
7. **Keep secrets secure** - Never commit API keys to repository
8. **Set up alerts** - For failed payments and errors

## Troubleshooting

### Payment Not Appearing

1. Check webhook logs for errors
2. Verify student admission number in reference
3. Check if payment is in "pending" status
4. Manually reconcile if needed

### Duplicate Payments

1. Check cache for transaction ID
2. Verify database for duplicate record
3. Check payment status (should not be "failed")
4. Investigate fraud patterns

### Signature Verification Failures

1. Verify public key is correct
2. Check webhook timestamp
3. Ensure body is not modified
4. Check for encoding issues

## Support

For issues or questions:
1. Check logs in `storage/logs/`
2. Review this documentation
3. Contact support with logs and transaction details
'''
