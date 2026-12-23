import type { ApiResponse, RequestParams, FetchOptions, SafeElement } from './types.js';

// Re-export types for convenience
export type { ApiResponse, RequestParams, FetchOptions, SafeElement } from './types.js';

/**
 * Validates that a URL is same-origin before using it for navigation.
 * Prevents Open Redirect vulnerabilities when redirecting to server-supplied URLs.
 */
export function isSameOrigin(url: string): boolean {
    try {
        return new URL(url, globalThis.location.href).origin === globalThis.location.origin;
    } catch {
        return false;
    }
}

/**
 * Safe JSON parser that always returns an object
 * @param data - Data to parse (can be string, object, or any type)
 * @returns Parsed object or empty object if parsing fails
 */
export function parsedata(data: unknown): ApiResponse | Record<string, any> {
    if (!data) return {};
    if (typeof data === 'object' && data !== null) return data as Record<string, any>;
    if (typeof data === 'string') {
        try {
            return JSON.parse(data) as Record<string, any>;
        } catch (e) {
            console.warn('JSON parse failed:', e);
            return {};
        }
    }
    return {};
}

/**
 * HTTP GET helper that serializes arrays as bracketed keys (key[]=v1&key[]=v2)
 * @param url - Request URL
 * @param params - Parameters to send
 * @param options - Additional fetch options
 * @returns Promise resolving to parsed JSON or text
 */
/**
 * The server refused the request and said why (a 409 with {"error": message}),
 * as the VAT guard does for a document. Callers that can say so show the
 * message instead of their generic failure text.
 */
export class RefusalError extends Error {}

async function refusalOf(response: Response): Promise<RefusalError | null> {
    if (response.status !== 409) return null;
    try {
        const body = JSON.parse(await response.text()) as { error?: unknown };
        if (typeof body.error === 'string' && body.error !== '') {
            return new RefusalError(body.error);
        }
    } catch {
        // not JSON: no reason to give
    }
    return null;
}

export async function getJson<T = unknown>(
    url: string,
    params?: RequestParams,
    options: FetchOptions = {}
): Promise<T> {
    let requestUrl = url;

    if (params) {
        const searchParams = new URLSearchParams();

        Object.entries(params).forEach(([key, value]) => {
            if (Array.isArray(value)) {
                // Append as key[] so server parses it as an array (matches jQuery behavior)
                value.forEach(item => {
                    if (item !== null && item !== undefined) {
                        searchParams.append(`${key}[]`, String(item));
                    }
                });
            } else if (value !== undefined && value !== null) {
                searchParams.append(key, String(value));
            }
        });

        const separator = url.includes('?') ? '&' : '?';
        requestUrl = `${url}${separator}${searchParams.toString()}`;
    }

    const defaultOptions: RequestInit = {
        method: 'GET',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { Accept: 'application/json' },
        ...options,
    };

    const response = await fetch(requestUrl, defaultOptions);

    if (!response.ok) {
        const refusal = await refusalOf(response);
        if (refusal) throw refusal;
        throw new Error(`Network response not ok: ${response.status}`);
    }

    const text = await response.text();

    try {
        return JSON.parse(text) as T;
    } catch (e) {
        console.warn('Response is not JSON, returning as text:', e);
        return text as T;
    }
}

export async function postJson<T = unknown>(url: string, body: unknown, csrfToken?: string): Promise<T> {
    const headers: Record<string, string> = {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
    };
    if (csrfToken) {
        headers['X-CSRF-Token'] = csrfToken;
    }
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        cache: 'no-store',
        headers,
        body: JSON.stringify(body),
    });

    if (!response.ok) {
        throw new Error(`Network response not ok: ${response.status}`);
    }

    const text = await response.text();

    try {
        return JSON.parse(text) as T;
    } catch (e) {
        console.warn('Response is not JSON, returning as text:', e);
        return text as T;
    }
}

/**
 * Safe closest element finder with fallback for older browsers
 * @param element - Starting element
 * @param selector - CSS selector to match
 * @returns Matching ancestor element or null
 */
export function closestSafe<T extends Element = Element>(
    element: Element | null,
    selector: string
): SafeElement<T> {
    try {
        if (!element) return null;

        if (typeof element.closest === 'function') {
            return element.closest(selector) as SafeElement<T>;
        }

        // Fallback: walk up parents manually
        let node = element as Element | null;
        while (node) {
            if (node.matches?.(selector)) {
                return node as SafeElement<T>;
            }
            node = node.parentElement;
        }
    } catch (e) {
        console.warn('closestSafe error:', e);
        return null;
    }

    return null;
}

/**
 * Safe DOM element getter with type safety
 * @param id - Element ID
 * @returns Element or null
 */
export function getElementById<T extends HTMLElement = HTMLElement>(id: string): SafeElement<T> {
    return document.getElementById(id) as SafeElement<T>;
}

/**
 * Safe DOM element selector with type safety
 * @param selector - CSS selector
 * @returns Element or null
 */
export function querySelector<T extends Element = Element>(selector: string): SafeElement<T> {
    return document.querySelector(selector) as SafeElement<T>;
}

/**
 * Safe DOM elements selector with type safety
 * @param selector - CSS selector
 * @returns NodeList of elements
 */
export function querySelectorAll<T extends Element = Element>(selector: string): NodeListOf<T> {
    return document.querySelectorAll(selector) as NodeListOf<T>;
}

/**
 * Get form field value safely
 * @param id - Element ID
 * @returns Value or empty string
 */
export function getInputValue(id: string): string {
    const element = getElementById<HTMLInputElement>(id);
    return element?.value || '';
}

function rejectAfter(ms: number, label: string): Promise<never> {
    return new Promise<never>((_, reject) => {
        setTimeout(() => reject(new Error(`Processing timeout for item ${label}`)), ms);
    });
}

/**
 * ES2024: Advanced Promise.withResolvers for batch data processing
 * Processes multiple async operations with timeout, retry, and progress tracking
 */
export async function processBatchWithProgress<T, R>(
    items: T[],
    processor: (item: T, index: number) => Promise<R>,
    options: {
        batchSize?: number;
        timeoutMs?: number;
        maxRetries?: number;
        onProgress?: (completed: number, total: number) => void;
    } = {}
): Promise<R[]> {
    const { batchSize = 5, timeoutMs = 30000, maxRetries = 3, onProgress } = options;
    const { promise, resolve, reject } = Promise.withResolvers<R[]>();

    const results: R[] = [];
    let completed = 0;

    // Process items in batches to avoid overwhelming the system
    const processBatch = async (batch: T[], startIndex: number): Promise<R[]> => {
        const batchPromises = batch.map(async (item, batchIndex) => {
            const globalIndex = startIndex + batchIndex;
            let lastError: Error | null = null;

            // Retry logic with exponential backoff
            for (let attempt = 0; attempt <= maxRetries; attempt++) {
                try {
                    const timeoutPromise = rejectAfter(timeoutMs, String(globalIndex));

                    const result = await Promise.race([
                        processor(item, globalIndex),
                        timeoutPromise
                    ]);

                    completed++;
                    onProgress?.(completed, items.length);
                    return result;
                } catch (error) {
                    lastError = error as Error;
                    if (attempt < maxRetries) {
                        // Exponential backoff: 100ms, 200ms, 400ms
                        await new Promise(r => setTimeout(r, 100 * Math.pow(2, attempt))); // NOSONAR typescript:S9382 — deliberate retry delay, must happen sequentially between attempts
                    }
                }
            }

            throw new Error(
                `Failed to process item ${globalIndex} after ${maxRetries + 1} attempts`,
                { cause: lastError }
            );
        });

        return Promise.all(batchPromises);
    };

    try {
        // Process all batches sequentially to control load
        for (let i = 0; i < items.length; i += batchSize) {
            const batch = items.slice(i, i + batchSize);
            const batchResults = await processBatch(batch, i); // NOSONAR typescript:S9382 — batches are processed sequentially on purpose, to control load
            results.push(...batchResults);
        }

        resolve(results);
    } catch (error) {
        reject(error);
    }

    return promise;
}
