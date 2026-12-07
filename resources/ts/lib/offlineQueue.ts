/**
 * Fila Offline-First (IndexedDB) para Modo Campo — Green Air v5.0
 * Permite catalogar árvores (com fotografia) sem sinal de internet e sincronizar automaticamente
 * assim que a conexão for restabelecida.
 */

import { appUrl, emitToast, getCsrfToken } from './api';

const DB_NAME = 'green-air-field-v1';
const DB_VERSION = 1;
const STORE_NAME = 'pending_trees';

export interface OfflineTreeDraft {
    id?: number;
    createdAt: string;
    species_id: string;
    speciesLabel: string;
    status_id: string;
    latitude: string;
    longitude: string;
    address: string;
    size: string;
    age_approx: string;
    observations: string;
    photoBlob: Blob;
    photoName: string;
}

function openQueueDb(): Promise<IDBDatabase> {
    return new Promise((resolve, reject) => {
        if (typeof indexedDB === 'undefined') {
            reject(new Error('IndexedDB indisponível neste navegador.'));
            return;
        }
        const req = indexedDB.open(DB_NAME, DB_VERSION);
        req.onupgradeneeded = () => {
            const db = req.result;
            if (!db.objectStoreNames.contains(STORE_NAME)) {
                db.createObjectStore(STORE_NAME, { keyPath: 'id', autoIncrement: true });
            }
        };
        req.onsuccess = () => resolve(req.result);
        req.onerror = () => reject(req.error ?? new Error('Falha ao abrir banco offline.'));
    });
}

function notifyQueueChange(): void {
    window.dispatchEvent(new CustomEvent('greenair:offline-queue-changed'));
}

/**
 * Enfileira um cadastro completo (incluindo o Blob da foto) no IndexedDB local
 */
export async function enqueueOfflineTree(draft: Omit<OfflineTreeDraft, 'id' | 'createdAt'>): Promise<number> {
    const db = await openQueueDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(STORE_NAME, 'readwrite');
        const store = tx.objectStore(STORE_NAME);
        const record: OfflineTreeDraft = {
            ...draft,
            createdAt: new Date().toISOString(),
        };
        const req = store.add(record);
        req.onsuccess = () => {
            notifyQueueChange();
            resolve(Number(req.result));
        };
        req.onerror = () => reject(req.error ?? new Error('Erro ao salvar na fila offline.'));
        tx.oncomplete = () => db.close();
    });
}

/**
 * Lista todos os cadastros aguardando sincronização
 */
export async function listOfflineTrees(): Promise<OfflineTreeDraft[]> {
    try {
        const db = await openQueueDb();
        return await new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_NAME, 'readonly');
            const req = tx.objectStore(STORE_NAME).getAll();
            req.onsuccess = () => resolve((req.result as OfflineTreeDraft[]) || []);
            req.onerror = () => reject(req.error);
            tx.oncomplete = () => db.close();
        });
    } catch {
        return [];
    }
}

/**
 * Conta quantos cadastros estão pendentes na fila offline
 */
export async function countOfflineTrees(): Promise<number> {
    try {
        const db = await openQueueDb();
        return await new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_NAME, 'readonly');
            const req = tx.objectStore(STORE_NAME).count();
            req.onsuccess = () => resolve(Number(req.result || 0));
            req.onerror = () => reject(req.error);
            tx.oncomplete = () => db.close();
        });
    } catch {
        return 0;
    }
}

/**
 * Remove um item já sincronizado da fila local
 */
export async function removeOfflineTree(id: number): Promise<void> {
    const db = await openQueueDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(STORE_NAME, 'readwrite');
        const req = tx.objectStore(STORE_NAME).delete(id);
        req.onsuccess = () => {
            notifyQueueChange();
            resolve();
        };
        req.onerror = () => reject(req.error);
        tx.oncomplete = () => db.close();
    });
}

let syncingLock = false;

/**
 * Sincroniza todos os cadastros pendentes com o servidor quando houver conexão
 */
export async function syncOfflineTrees(): Promise<{ synced: number; failed: number }> {
    if (syncingLock || !navigator.onLine) {
        return { synced: 0, failed: 0 };
    }
    syncingLock = true;
    let synced = 0;
    let failed = 0;

    try {
        const items = await listOfflineTrees();
        if (items.length === 0) {
            return { synced: 0, failed: 0 };
        }

        const csrf = getCsrfToken();

        for (const item of items) {
            try {
                const formData = new FormData();
                formData.append('_csrf', csrf);
                formData.append('species_id', item.species_id);
                formData.append('status_id', item.status_id);
                formData.append('latitude', item.latitude);
                formData.append('longitude', item.longitude);
                formData.append('address', item.address);
                formData.append('size', item.size);
                formData.append('age_approx', item.age_approx);
                formData.append('observations', item.observations);
                formData.append('photo', item.photoBlob, item.photoName || 'arvore-campo.jpg');

                const res = await fetch(appUrl('cadastrar-arvore'), {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrf,
                    },
                    credentials: 'same-origin',
                    body: formData,
                });

                if (res.ok) {
                    if (typeof item.id === 'number') {
                        await removeOfflineTree(item.id);
                    }
                    synced++;
                } else {
                    failed++;
                }
            } catch {
                failed++;
            }
        }

        if (synced > 0) {
            emitToast(
                'success',
                `${synced} árvore(s) capturada(s) offline sincronizada(s) com o atlas!`
            );
        } else if (failed > 0) {
            emitToast(
                'error',
                'Não foi possível sincronizar os cadastros offline agora. Verifique se você está logado.'
            );
        }
    } finally {
        syncingLock = false;
        notifyQueueChange();
    }

    return { synced, failed };
}
