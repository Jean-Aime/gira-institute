import { ChatPanel } from '../../components/ChatPanel';
import { PageHeader } from '../../components/common';

export function AdminChatPage() {
  return (
    <div className="space-y-4">
      <PageHeader title="Messages" description="Direct communication between institute staff and students." />
      <ChatPanel />
    </div>
  );
}
