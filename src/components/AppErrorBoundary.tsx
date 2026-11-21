import { Component, type ErrorInfo, type ReactNode } from 'react';

interface State {
  hasError: boolean;
}

export class AppErrorBoundary extends Component<{ children: ReactNode }, State> {
  state: State = { hasError: false };

  static getDerivedStateFromError(): State {
    return { hasError: true };
  }

  componentDidCatch(error: Error, info: ErrorInfo): void {
    console.error('GLOBAL interface error', error, info.componentStack);
  }

  render() {
    if (this.state.hasError) {
      return (
        <div className="flex min-h-screen items-center justify-center bg-navy-50 p-6">
          <div className="max-w-md rounded-xl border border-navy-100 bg-white p-8 text-center shadow-card">
            <img src="/logo-512.png" alt="Global Institute logo" className="mx-auto h-14 w-14" />
            <h1 className="mt-4 font-serif text-2xl font-semibold text-navy-950">Something went wrong</h1>
            <p className="mt-2 text-sm text-navy-500">
              The interface encountered an unexpected error. Your account and records are unaffected.
            </p>
            <button
              type="button"
              onClick={() => window.location.reload()}
              className="mt-5 rounded-lg bg-ink px-4 py-2.5 text-sm font-medium text-paper transition hover:bg-brass-400 hover:text-ink"
            >
              Reload the platform
            </button>
          </div>
        </div>
      );
    }
    return this.props.children;
  }
}
