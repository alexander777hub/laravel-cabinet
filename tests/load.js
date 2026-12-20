import http from "k6/http";
import { check } from "k6";

export const options = {
    vus: 6,
    duration: "20s",
    summaryTrendStats: ["avg", "med", "p(95)", "p(99)"],
    thresholds: { checks: ["rate==1"], http_req_failed: ["rate==0"] },
};

export default function () {
    const res = http.get("http://nginx/");
    check(res, {
        "offer rendered": (r) =>
            r.status === 200 && r.body.includes("131 786 ₽"),
    });
}
