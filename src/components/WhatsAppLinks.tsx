import { MessageCircle } from 'lucide-react';

const CONTACTS = [
  { number: '250788663754', label: '+250 788 663 754' },
];

export const WHATSAPP_CONTACTS = CONTACTS;

export function whatsappLink(number: string, message: string): string {
  return `https://wa.me/${number}?text=${encodeURIComponent(message)}`;
}

export function openWhatsApp(number: string, message: string): void {
  window.location.assign(whatsappLink(number, message));
}

export function WhatsAppLinks({ message, className = '' }: { message: string; className?: string }) {
  const text = encodeURIComponent(message);

  return (
    <div className={`flex flex-wrap gap-2 ${className}`}>
      {CONTACTS.map((contact) => (
        <a
          key={contact.number}
          href={`https://wa.me/${contact.number}?text=${text}`}
          target="_blank"
          rel="noopener noreferrer"
          className="inline-flex items-center gap-1.5 text-xs font-medium text-ink/70 transition hover:text-brass-700"
        >
          <MessageCircle className="h-3.5 w-3.5" />
          {contact.label}
        </a>
      ))}
    </div>
  );
}
