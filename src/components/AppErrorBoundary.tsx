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
    console.error('GIRA interface error', error, info.componentStack);
  }

  render() {
    if (this.state.hasError) {
      return (
        <div className="flex min-h-screen items-center justify-center bg-navy-50 p-6">
          <div className="max-w-md rounded-xl border border-navy-100 bg-white p-8 text-center shadow-card">
            <img src="/logo-512.png" alt="GIRA Institute" className="mx-auto h-14 w-14" />
            <h1 className="mt-4 font-serif text-2xl font-semibold text-navy-950">Something went wrong</h1>
            <p className="mt-2 text-sm text-navy-500">
              The interface encountered an unexpected error. Your account and records are unaffected.
            </p>
            <button
              type="button"
              onClick={() => window.location.reload()}
              className="mt-5 rounded-lg bg-royal-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-royal-700"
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
