import type * as React from 'react';
import { useMemo, useState, type ReactNode } from 'react';
import { Pencil, Plus, Search, Trash2, Upload } from 'lucide-react';
import { ApiError, api, uploadFile } from '../lib/api';
import { formatDate, titleCase, truncate } from '../lib/format';
import { useApi } from '../lib/hooks';
import { AssetImage, LoadingBlock, ErrorBlock, EmptyBlock, PageHeader, TableShell, Td, Th } from '../components/common';
import { Alert, Button, Checkbox, Field, Input, Modal, Select, Textarea, useToast, cn } from '../components/ui';

export interface FieldDefinition {
  type: 'text' | 'textarea' | 'int' | 'decimal' | 'bool' | 'select' | 'datetime' | 'file';
  required?: boolean;
  options?: string[];
}

interface ResourceResponse {
  items: Record<string, any>[];
  fields: Record<string, FieldDefinition>;
  label: string;
}

type Values = Record<string, any>;

const HIDDEN_FIELDS = new Set(['content', 'detailed_description', 'features', 'requirements', 'description', 'bio', 'pricing_notes']);

export function AdminResourcePage({
  resource,
  title,
  description,
  columns,
  extraActions,
  createLabel = 'Add record',
  readOnly = false,
  maxRecords,
}: {
  resource: string;
  title: string;
  description?: string;
  columns?: string[];
  extraActions?: (row: Record<string, any>) => ReactNode;
  createLabel?: string;
  readOnly?: boolean;
  maxRecords?: number;
}) {
  const { data, loading, error, reload } = useApi<ResourceResponse>(`/admin/${resource}`);
  const [search, setSearch] = useState('');
  const [editing, setEditing] = useState<Record<string, any> | null>(null);
  const [creating, setCreating] = useState(false);
  const [values, setValues] = useState<Values>({});
  const [uploading, setUploading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [formError, setFormError] = useState<string | null>(null);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const { push } = useToast();

  const fields = data?.fields ?? {};
  const items = data?.items ?? [];
  const visibleColumns = useMemo(() => {
    if (columns) return columns;
    const keys = Object.keys(fields).filter((key) => !HIDDEN_FIELDS.has(key));
    return ['id', ...keys.slice(0, 5)];
  }, [columns, fields]);

  const filtered = items.filter((row) => {
    if (!search.trim()) return true;
    const haystack = Object.values(row).join(' ').toLowerCase();
    return haystack.includes(search.toLowerCase());
  });

  const startCreate = () => {
    const initial: Values = {};
    Object.entries(fields).forEach(([key, field]) => {
      if (field.type === 'bool') initial[key] = 1;
      if (field.type === 'select' && field.options?.[0]) initial[key] = field.options[0];
    });
    setValues(initial);
    setFieldErrors({});
    setFormError(null);
    setCreating(true);
    setEditing(null);
  };

  const startEdit = (row: Record<string, any>) => {
    const initial: Values = {};
    Object.keys(fields).forEach((key) => {
      initial[key] = row[key] ?? '';
    });
    setValues(initial);
    setFieldErrors({});
    setFormError(null);
    setEditing(row);
    setCreating(false);
  };

  const close = () => {
    setCreating(false);
    setEditing(null);
    setFormError(null);
  };

  const setValue = (key: string, value: any) => setValues((current) => ({ ...current, [key]: value }));

  const save = async (event: React.FormEvent) => {
    event.preventDefault();
    setSaving(true);
    setFormError(null);
    setFieldErrors({});
    try {
      if (resource === 'resources') {
        if (editing) {
          await api.patch(`/admin/resources/${editing.id}`, {
            title: values.title ?? '',
            description: values.description ?? '',
            video_url: values.video_url ?? '',
            external_link: values.external_link ?? '',
          });
          push('Resource updated.');
        } else {
          const form = new FormData();
          ['student_id', 'title', 'resource_type', 'description', 'video_url', 'external_link'].forEach((key) => {
            if (values[key] !== undefined && values[key] !== '') form.append(key, String(values[key]));
          });
          if (values.file instanceof File) form.append('file', values.file);
          await api.post('/admin/resources', form);
          push('Resource shared with the student.');
        }
      } else if (editing) {
        await api.put(`/admin/${resource}/${editing.id}`, values);
        push('Record updated.');
      } else {
        await api.post(`/admin/${resource}`, values);
        push('Record created.');
      }
      close();
      reload();
    } catch (err) {
      if (err instanceof ApiError) {
        setFormError(err.message);
        setFieldErrors(err.fields);
      } else {
        setFormError('The record could not be saved.');
      }
    } finally {
      setSaving(false);
    }
  };

  const remove = async (row: Record<string, any>) => {
    if (!window.confirm(`Delete this ${data?.label?.toLowerCase() ?? 'record'}? Records with operational history are deactivated instead.`)) return;
    try {
      const result = await api.del<{ archived?: boolean; message?: string }>(`/admin/${resource}/${row.id}`);
      push(result?.message ?? 'Record deleted.', result?.archived ? 'info' : 'success');
      reload();
    } catch (err) {
      push(err instanceof ApiError ? err.message : 'The record could not be deleted.', 'error');
    }
  };

  const upload = async (key: string, file: File) => {
    setUploading(true);
    try {
      const result = await uploadFile(file, 'public');
      setValue(key, result.url ?? result.path);
      push('File uploaded.');
    } catch (err) {
      push(err instanceof ApiError ? err.message : 'Upload failed.', 'error');
    } finally {
      setUploading(false);
    }
  };

  const renderCell = (key: string, row: Record<string, any>) => {
    const value = row[key];
    const field = fields[key];
    if (field?.type === 'bool' || key === 'is_active' || key === 'is_published' || key === 'is_featured') {
      return Number(value) === 1 ? (
        <span className="font-medium text-emerald-700">Yes</span>
      ) : (
        <span className="text-navy-400">No</span>
      );
    }
    if (key === 'price' || key === 'base_price' || key === 'price_range_min') {
      return Number(value ?? 0).toLocaleString();
    }
    if (field?.type === 'datetime' || key.endsWith('_at')) return formatDate(value, true);
    if (key === 'course_id' && row.course_title) return row.course_title;
    if (typeof value === 'string' && value.length > 80) return truncate(value, 70);
    if (value === null || value === undefined || value === '') return <span className="text-navy-300">—</span>;
    return String(value);
  };

  return (
    <div className="space-y-5">
      <PageHeader
        title={title}
        description={description}
        actions={
          !readOnly && (maxRecords === undefined || items.length < maxRecords) ? (
            <Button onClick={startCreate}>
              <Plus className="h-4 w-4" /> {createLabel}
            </Button>
          ) : null
        }
      />

      <div className="flex flex-wrap items-center gap-3">
        <div className="relative min-w-56 flex-1 sm:max-w-sm">
          <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-navy-400" />
          <Input value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Search records…" className="pl-9" />
        </div>
        <p className="text-xs text-navy-500">{filtered.length} record(s)</p>
      </div>

      {loading ? (
        <LoadingBlock />
      ) : error ? (
        <ErrorBlock message={error} onRetry={reload} />
      ) : filtered.length === 0 ? (
        <EmptyBlock
          title="No records found"
          description={search ? 'Try a different search term.' : 'Create the first record to populate this module.'}
          action={!readOnly && (maxRecords === undefined || items.length < maxRecords) ? <Button onClick={startCreate}>{createLabel}</Button> : undefined}
        />
      ) : (
        <TableShell>
          <thead>
            <tr>
              {visibleColumns.map((key) => (
                <Th key={key}>{titleCase(key.replace(/^is_/, ''))}</Th>
              ))}
              <Th className="text-right">Actions</Th>
            </tr>
          </thead>
          <tbody>
            {filtered.map((row) => (
              <tr key={row.id} className="hover:bg-navy-50/50">
                {visibleColumns.map((key) => (
                  <Td key={key}>{renderCell(key, row)}</Td>
                ))}
                <Td className="text-right">
                  <div className="flex items-center justify-end gap-1">
                    {extraActions?.(row)}
                    {!readOnly ? (
                      <>
                        <button
                          type="button"
                          onClick={() => startEdit(row)}
                          className="rounded p-1.5 text-navy-500 hover:bg-royal-50 hover:text-royal-700"
                          aria-label="Edit"
                        >
                          <Pencil className="h-4 w-4" />
                        </button>
                        <button
                          type="button"
                          onClick={() => remove(row)}
                          className="rounded p-1.5 text-navy-400 hover:bg-red-50 hover:text-red-600"
                          aria-label="Delete"
                        >
                          <Trash2 className="h-4 w-4" />
                        </button>
                      </>
                    ) : null}
                  </div>
                </Td>
              </tr>
            ))}
          </tbody>
        </TableShell>
      )}

      <Modal
        open={creating || editing !== null}
        onClose={close}
        title={editing ? `Edit ${data?.label ?? 'record'}` : createLabel}
        description={editing ? `Record #${editing.id}` : 'Complete the fields below. Required fields are marked.'}
        size="lg"
      >
        {formError ? <Alert tone="danger" className="mb-4">{formError}</Alert> : null}
        <form onSubmit={save} className="space-y-4">
          <div className="grid gap-4 sm:grid-cols-2">
            {Object.entries(fields).map(([key, field]) => {
              const value = values[key] ?? '';
              const error = fieldErrors[key];
              const isImage = /image|photo|banner|featured_image/i.test(key);
              const input = (() => {
                if (field.type === 'textarea') {
                  return <Textarea value={value} onChange={(event) => setValue(key, event.target.value)} rows={4} />;
                }
                if (field.type === 'select') {
                  return (
                    <Select value={value} onChange={(event) => setValue(key, event.target.value)}>
                      <option value="">Select…</option>
                      {(field.options ?? []).map((option) => (
                        <option key={option} value={option}>
                          {titleCase(option)}
                        </option>
                      ))}
                    </Select>
                  );
                }
                if (field.type === 'bool') {
                  return (
                    <Checkbox
                      label={titleCase(key)}
                      checked={Number(value) === 1}
                      onChange={(event) => setValue(key, event.target.checked ? 1 : 0)}
                    />
                  );
                }
                if (field.type === 'datetime') {
                  return <Input type="datetime-local" value={String(value).replace(' ', 'T').slice(0, 16)} onChange={(event) => setValue(key, event.target.value)} />;
                }
                if (field.type === 'file') {
                  return (
                    <Input
                      type="file"
                      onChange={(event) => {
                        const file = event.target.files?.[0];
                        if (file) setValue(key, file);
                      }}
                    />
                  );
                }
                return (
                  <Input
                    type={field.type === 'int' || field.type === 'decimal' ? 'number' : 'text'}
                    step={field.type === 'decimal' ? '0.01' : undefined}
                    value={value}
                    onChange={(event) => setValue(key, event.target.value)}
                  />
                );
              })();

              if (field.type === 'bool') {
                return (
                  <div key={key} className="flex items-center pt-6">
                    {input}
                  </div>
                );
              }

              return (
                <Field
                  key={key}
                  label={titleCase(key)}
                  required={field.required}
                  error={error}
                  className={field.type === 'textarea' ? 'sm:col-span-2' : undefined}
                >
                  {input}
                  {isImage ? (
                    <div className="mt-1 flex items-center gap-2">
                      <label className={cn('inline-flex cursor-pointer items-center gap-1 text-xs font-medium text-royal-700', uploading && 'opacity-60')}>
                        <Upload className="h-3.5 w-3.5" /> {uploading ? 'Uploading…' : 'Upload image'}
                        <input
                          type="file"
                          accept="image/*"
                          className="sr-only"
                          disabled={uploading}
                          onChange={(event) => {
                            const file = event.target.files?.[0];
                            if (file) void upload(key, file);
                          }}
                        />
                      </label>
                      {value ? <AssetImage src={String(value)} alt="" className="h-8 w-12 rounded" /> : null}
                    </div>
                  ) : null}
                </Field>
              );
            })}
          </div>
          <div className="flex justify-end gap-2 border-t border-navy-100 pt-4">
            <Button type="button" variant="secondary" onClick={close}>
              Cancel
            </Button>
            <Button type="submit" loading={saving}>
              {editing ? 'Save changes' : 'Create record'}
            </Button>
          </div>
        </form>
      </Modal>
    </div>
  );
}
