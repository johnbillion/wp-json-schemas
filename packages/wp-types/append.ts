
type ValueOf<T> = T[keyof T]

/**
 * An enveloped REST API response (with `?_envelope`).
 *
 * @template T A REST API response type.
 */
export interface WP_REST_API_Envelope<T extends ValueOf<WP["REST_API"]>> {
	/**
	 * The response body
	 */
	body: T;
	/**
	 * The HTTP status code
	 */
	status: WP_Http_Status_Code;
	/**
	 * The HTTP headers
	 */
	headers: {
		[k: string]: string|number;
	};
	[k: string]: unknown;
}

/**
 * The REST API response when an item is permanently deleted, as opposed to being moved to the trash.
 *
 * @template T The REST API response type of the deleted item.
 */
export interface WP_REST_API_Deleted<T extends ValueOf<WP["REST_API"]>> {
	/**
	 * Whether the item was deleted. Always true, as an error is returned if the deletion fails.
	 */
	deleted: true;
	/**
	 * The item as it was before it was deleted
	 */
	previous: T;
	[k: string]: unknown;
}
