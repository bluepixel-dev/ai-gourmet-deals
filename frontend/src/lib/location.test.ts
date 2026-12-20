import { describe, expect, it } from "vitest";
import { geoErrorMessage, reasonFromCode } from "@/lib/location";

describe("reasonFromCode", () => {
    it.each([
        [1, "denied"],
        [2, "unavailable"],
        [3, "timeout"],
        [99, "unavailable"],
    ])("code %d → %s", (code, expected) => {
        expect(reasonFromCode(code)).toBe(expected);
    });
});

describe("geoErrorMessage", () => {
    it.each(["denied", "unavailable", "timeout", "unsupported"] as const)(
        "%s のメッセージが空でない",
        (reason) => {
            expect(geoErrorMessage(reason)).not.toBe("");
        },
    );
});