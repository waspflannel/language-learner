"""The model's 92 input features, built one review at a time.

Follows INTEGRATION.md sections 6.5, 6.6 and 6.10 of the model package. Query rows ("the card is shown
now") use the show-time interval and carry no rating or duration; answer rows carry both. Every counter
here is user-wide, so one FeatureState belongs to exactly one user's whole history.
"""
import copy
import math

import numpy as np

TWO_PI = 2 * math.pi
SECONDS_PER_DAY = 86400
CALENDAR_PERIODS_DAYS = (3, 7, 30, 100, 365, 3650, 36500)
CODE_DIMS = {"card": 12, "note": 12, "deck": 8, "preset": 8}


def log_or_zero(value: float) -> float:
    # The model was trained with -1 (a card's first review) mapping to 0, including running sums that equal -1.
    return 0.0 if value == -1 else math.log(1 + 1e-5 + value)


class CardClock:
    """What the feature builder remembers about one card between its reviews."""

    def __init__(self, review_index: int, new_cards_seen: int, cumulative_days: float, cumulative_seconds: float, first_day: int):
        self.review_index = review_index
        self.new_cards_seen = new_cards_seen
        self.cumulative_days = cumulative_days
        self.cumulative_seconds = cumulative_seconds
        self.first_day = first_day


class FeatureState:
    def __init__(self, seed: int = 20261122):
        # Entity codes only let the model tell entities apart. They come from a seeded generator in first-seen
        # order, so replaying the same history always gives the same codes.
        self.code_rng = np.random.default_rng(seed)
        self.codes: dict[str, dict[str, np.ndarray]] = {stream: {} for stream in CODE_DIMS}
        self.review_count = 0
        self.previous_review_day: int | None = None
        self.new_cards_seen = 0
        self.today: int | None = None
        self.new_cards_today = 0
        self.reviews_today = 0
        self.cards: dict[str, CardClock] = {}

    def query_row(self, item: dict, day: int, show_seconds: float, elapsed_days: float) -> np.ndarray:
        """Features for 'this already-reviewed card is shown now'. Changes no state."""
        clock = self.cards[item["card"]]
        return self._row(
            item, self._entity_codes(item, persist=False), day,
            show_seconds, elapsed_days,
            clock.cumulative_days + elapsed_days, clock.cumulative_seconds + show_seconds, clock.first_day,
            rating=0, duration_ms=0, is_query=True,
        )

    def answer_row(self, item: dict, day: int, elapsed_seconds: float, elapsed_days: float,
                   rating: int, duration_ms: float, persist: bool) -> np.ndarray:
        """Features for an answer. With persist=False this is a what-if: nothing is remembered."""
        clock = self.cards.get(item["card"])
        if clock is None:
            elapsed_seconds = elapsed_days = -1
            cumulative_days, cumulative_seconds, first_day = -1, -1, day
        else:
            cumulative_days = clock.cumulative_days + elapsed_days
            cumulative_seconds = clock.cumulative_seconds + elapsed_seconds
            first_day = clock.first_day

        row = self._row(
            item, self._entity_codes(item, persist), day,
            elapsed_seconds, elapsed_days, cumulative_days, cumulative_seconds, first_day,
            rating, duration_ms, is_query=False,
        )
        if persist:
            self._remember_answer(item["card"], day, clock is None, cumulative_days, cumulative_seconds, first_day)
        return row

    def _remember_answer(self, card: str, day: int, is_new: bool, cumulative_days: float,
                         cumulative_seconds: float, first_day: int) -> None:
        self.review_count += 1
        if self.today != day:
            self.today, self.new_cards_today, self.reviews_today = day, 0, 0
        if is_new:
            self.new_cards_seen += 1
            self.new_cards_today += 1
        self.reviews_today += 1
        self.previous_review_day = day
        self.cards[card] = CardClock(self.review_count, self.new_cards_seen, cumulative_days, cumulative_seconds, first_day)

    def _entity_codes(self, item: dict, persist: bool) -> dict[str, np.ndarray]:
        # A what-if must not consume the generator, or the codes handed out later would shift.
        rng = self.code_rng if persist else copy.deepcopy(self.code_rng)
        codes = {}
        for stream, dims in CODE_DIMS.items():
            code = self.codes[stream].get(item[stream])
            if code is None:
                code = (rng.integers(0, 4, dims) - 1.5).astype(np.float32)
                if persist:
                    self.codes[stream][item[stream]] = code
            codes[stream] = code
        return codes

    def _row(self, item, codes, day, elapsed_seconds, elapsed_days, cumulative_days, cumulative_seconds,
             first_day, rating, duration_ms, is_query) -> np.ndarray:
        features = np.zeros(92, dtype=np.float32)
        clock = self.cards.get(item["card"])
        is_new = clock is None

        features[0] = (log_or_zero(elapsed_days) - 1.51) / 1.62
        features[1] = (log_or_zero(cumulative_days) - 2.14) / 2.25
        features[2] = (log_or_zero(elapsed_seconds) - 9.96) / 5.21
        phase = (elapsed_seconds % SECONDS_PER_DAY) * TWO_PI / SECONDS_PER_DAY
        features[3], features[4] = math.sin(phase), math.cos(phase)
        features[5] = (log_or_zero(cumulative_seconds) - 10.86) / 5.80
        phase = (cumulative_seconds % SECONDS_PER_DAY) * TWO_PI / SECONDS_PER_DAY
        features[6], features[7] = math.sin(phase), math.cos(phase)
        if not is_query:
            features[8] = (math.log(10 + duration_ms) - 8.9) / 1.07
            features[8 + rating] = 1.0
        # 13..15 (deleted-entity flags) stay 0: this model is trained leak-free.

        # Clamped: an answer recorded out of order (a back-dated review) must not produce a negative gap.
        days_since_any_review = 0 if self.previous_review_day is None else max(0, day - self.previous_review_day)
        features[16] = math.log(math.log(math.e + days_since_any_review))
        features[17] = ((day % 7) - 3) / 3

        new_cards_seen_now = self.new_cards_seen + (1 if is_new else 0)
        new_cards_between = 0 if is_new else new_cards_seen_now - clock.new_cards_seen
        reviews_between = 0 if is_new else max(0, self.review_count - clock.review_index)
        new_cards_today = (self.new_cards_today if self.today == day else 0) + (1 if is_new else 0)
        reviews_today = self.reviews_today if self.today == day else 0
        features[18] = (math.log(3 + new_cards_between) - 2.945) / 2.011
        features[19] = (math.log(3 + reviews_between) - 4.64) / 2.59
        features[20] = (math.log(3 + new_cards_today) - 2.55) / 1.41
        features[21] = (math.log(3 + reviews_today) - 4.59) / 1.30
        # 22 (card state) is zeroed inside the model.
        features[23] = 1.0 if is_query else 0.0

        features[24:36] = codes["card"]
        features[36:48] = codes["note"]
        features[48:56] = codes["deck"]
        features[56:64] = codes["preset"]

        index = 64
        for period in CALENDAR_PERIODS_DAYS:
            angle = TWO_PI / period
            features[index:index + 4] = (
                math.sin(angle * (day % period)), math.cos(angle * (day % period)),
                math.sin(angle * (first_day % period)), math.cos(angle * (first_day % period)),
            )
            index += 4
        return features
