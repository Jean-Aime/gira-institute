export interface PaymentInstructions {
  title: string
  steps: string[]
  whatsapp: string | null
}

export interface PaymentMethod {
  key: string
  label: string
  sub: string
  icon: string
  instructions: (amount: number) => PaymentInstructions
}

/**
 * Payment options offered at every checkout.
 *
 * Both entries are manual: the buyer transfers, then confirms on WhatsApp and a
 * member of staff verifies. Do not add a card / online option here until a
 * gateway is actually wired up — selecting a method that cannot complete leaves
 * the buyer stuck at the instructions step.
 */
export const PAYMENT_METHODS: PaymentMethod[] = [
  {
    key:   'mobile_money',
    label: 'Mobile Money',
    sub:   'MTN MoMo · Airtel Money',
    icon:  '📱',
    instructions: (amount: number) => ({
      title: 'Pay via MTN Mobile Money',
      steps: [
        `Dial *182*1*1*0788663754*${amount.toLocaleString()}# on your phone`,
        'Enter your Mobile Money PIN to confirm',
        'Copy the transaction ID you receive',
        'Send it to us on WhatsApp to confirm your payment',
      ],
      whatsapp: `https://wa.me/250788663754?text=Payment%20Confirmation%0A%0AAmount%3A%20RWF%20${amount.toLocaleString()}%0AMethod%3A%20Mobile%20Money%0ATransaction%20ID%3A%20%5BEnter%20here%5D`,
    }),
  },
  {
    key:   'bank_transfer',
    label: 'Bank Transfer',
    sub:   'Bank of Kigali',
    icon:  '🏦',
    instructions: (amount: number) => ({
      title: 'Pay via Bank Transfer',
      steps: [
        'Transfer to: TUYISENGE THEONESTE',
        'Bank: Bank of Kigali',
        'RWF Account: 1001 8147 7487',
        `Amount: RWF ${amount.toLocaleString()}`,
        'Send your transfer receipt on WhatsApp to confirm',
      ],
      whatsapp: `https://wa.me/250788663754?text=Payment%20Confirmation%0A%0AAmount%3A%20RWF%20${amount.toLocaleString()}%0AMethod%3A%20Bank%20Transfer%0AReference%3A%20%5BEnter%20here%5D`,
    }),
  },
]
