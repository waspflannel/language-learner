import { useCallback, useRef } from 'react';

/**
 * Milliseconds since the component mounted, i.e. since the card was shown. Review pages key their card
 * component by id, so each card gets a fresh timer. The scheduler uses this as the answer time.
 */
export function useAnswerTimer(): () => number {
    const shownAt = useRef(performance.now());

    return useCallback(
        () => Math.round(performance.now() - shownAt.current),
        [],
    );
}
