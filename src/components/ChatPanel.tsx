import { useEffect, useRef, useState } from 'react';
import { MessageSquare, Send } from 'lucide-react';
import { api } from '../lib/api';
import { relativeTime } from '../lib/format';
import type { ChatMessage, ChatThread } from '../types';
import { Avatar, EmptyBlock, LoadingBlock } from './common';
import { Button, Input, cn } from './ui';
import { useAuth } from '../contexts/AuthContext';

export function ChatPanel() {
  const { user } = useAuth();
  const [threads, setThreads] = useState<ChatThread[]>([]);
  const [activeId, setActiveId] = useState<number | null>(null);
  const [messages, setMessages] = useState<ChatMessage[]>([]);
  const [contact, setContact] = useState<{ name: string; role: string } | null>(null);
  const [draft, setDraft] = useState('');
  const [loading, setLoading] = useState(true);
  const [sending, setSending] = useState(false);
  const bottom = useRef<HTMLDivElement>(null);

  useEffect(() => {
    api
      .get<{ threads: ChatThread[]; mode: string }>('/chat/threads')
      .then((result) => {
        setThreads(result.threads);
        setActiveId((current) => current ?? result.threads[0]?.user_id ?? null);
      })
      .catch(() => setThreads([]))
      .finally(() => setLoading(false));
  }, []);

  useEffect(() => {
    if (!activeId) return;
    let active = true;
    const load = () => {
      api
        .get<{ contact: { name: string; role: string }; messages: ChatMessage[] }>(`/chat/threads/${activeId}/messages`)
        .then((result) => {
          if (!active) return;
          setMessages(result.messages);
          setContact(result.contact);
        })
        .catch(() => undefined);
    };
    load();
    const timer = window.setInterval(load, 5000);
    return () => {
      active = false;
      window.clearInterval(timer);
    };
  }, [activeId]);

  useEffect(() => {
    bottom.current?.scrollIntoView({ behavior: 'smooth' });
  }, [messages.length]);

  const send = async () => {
    if (!activeId || !draft.trim() || sending) return;
    setSending(true);
    const text = draft.trim();
    setDraft('');
    try {
      const message = await api.post<ChatMessage>('/chat/messages', { receiver_id: activeId, message: text });
      setMessages((current) => [...current, message]);
      setThreads((current) =>
        current.map((thread) =>
          thread.user_id === activeId ? { ...thread, last_message: text, last_message_at: message.created_at } : thread,
        ),
      );
    } catch {
      setDraft(text);
    } finally {
      setSending(false);
    }
  };

  if (loading) return <LoadingBlock label="Loading conversations…" />;
  if (threads.length === 0) {
    return <EmptyBlock title="No contacts available" description="Institute staff will appear here when messaging is enabled for your account." />;
  }

  return (
    <div className="grid overflow-hidden rounded-xl border border-navy-100 bg-white shadow-card lg:grid-cols-[280px_1fr]">
      <div className="border-b border-navy-100 lg:border-b-0 lg:border-r">
        <div className="max-h-56 overflow-y-auto lg:max-h-[32rem]">
          {threads.map((thread) => (
            <button
              key={thread.user_id}
              type="button"
              onClick={() => setActiveId(thread.user_id)}
              className={cn(
                'flex w-full items-start gap-2.5 border-b border-navy-50 px-3 py-3 text-left hover:bg-navy-50',
                activeId === thread.user_id && 'bg-royal-50/60',
              )}
            >
              <Avatar name={thread.name} />
              <span className="min-w-0 flex-1">
                <span className="flex items-center justify-between gap-2">
                  <span className="truncate text-sm font-medium text-navy-800">{thread.name}</span>
                  {thread.unread > 0 ? (
                    <span className="rounded-full bg-gold-500 px-1.5 text-[10px] font-semibold text-navy-950">{thread.unread}</span>
                  ) : null}
                </span>
                <span className="mt-0.5 block truncate text-xs text-navy-500">{thread.last_message ?? 'Start a conversation'}</span>
                <span className="mt-0.5 block text-[10px] uppercase tracking-wide text-navy-400">
                  {thread.last_message_at ? relativeTime(thread.last_message_at) : thread.role}
                </span>
              </span>
            </button>
          ))}
        </div>
      </div>

      <div className="flex min-h-[26rem] flex-col">
        {activeId ? (
          <>
            <div className="flex items-center gap-2 border-b border-navy-100 px-4 py-2.5">
              <Avatar name={contact?.name} />
              <div>
                <p className="text-sm font-medium text-navy-800">{contact?.name ?? 'Conversation'}</p>
                <p className="text-[10px] uppercase tracking-wide text-navy-400">{contact?.role ?? ''}</p>
              </div>
            </div>
            <div className="flex-1 space-y-3 overflow-y-auto bg-navy-50/30 px-4 py-4" style={{ maxHeight: '26rem' }}>
              {messages.length === 0 ? (
                <p className="py-10 text-center text-sm text-navy-400">No messages yet. Say hello to begin.</p>
              ) : (
                messages.map((message) => (
                  <div key={message.id} className={cn('flex', message.mine ? 'justify-end' : 'justify-start')}>
                    <div
                      className={cn(
                        'max-w-[80%] rounded-2xl px-3.5 py-2 text-sm',
                        message.mine ? 'rounded-br-sm bg-royal-600 text-white' : 'rounded-bl-sm border border-navy-100 bg-white text-navy-800',
                      )}
                    >
                      <p className="whitespace-pre-wrap break-words">{message.message}</p>
                      <p className={cn('mt-1 text-[10px]', message.mine ? 'text-white/60' : 'text-navy-400')}>
                        {relativeTime(message.created_at)}
                      </p>
                    </div>
                  </div>
                ))
              )}
              <div ref={bottom} />
            </div>
            <form
              onSubmit={(event) => {
                event.preventDefault();
                void send();
              }}
              className="flex items-center gap-2 border-t border-navy-100 p-3"
            >
              <Input
                value={draft}
                onChange={(event) => setDraft(event.target.value)}
                placeholder="Write a message…"
                aria-label="Message"
                maxLength={5000}
              />
              <Button type="submit" disabled={!draft.trim() || sending} aria-label="Send message">
                <Send className="h-4 w-4" />
              </Button>
            </form>
          </>
        ) : (
          <div className="flex flex-1 flex-col items-center justify-center gap-2 text-sm text-navy-400">
            <MessageSquare className="h-6 w-6" />
            Choose a conversation
          </div>
        )}
      </div>
      <p className="sr-only">Signed in as {user?.full_name}</p>
    </div>
  );
}
