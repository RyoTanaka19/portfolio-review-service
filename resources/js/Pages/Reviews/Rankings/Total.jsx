import React from "react";
import AppLayout from "@/Layouts/AppLayout";
import RankingList from "@/Pages/Reviews/Rankings/Partials/RankingList";

export default function Total({ portfolios }) {
    return (
        <AppLayout>
            <RankingList
                portfolios={portfolios}
                colors={{
                    rank: "text-orange-700",
                    tag: "bg-orange-50 text-orange-700",
                    title: "text-orange-700 hover:underline",
                    author: "text-orange-700 hover:underline",
                    reviews: "text-orange-700",
                    link: "text-orange-700 hover:underline",
                }}
                headerProps={{
                    title: "レビュー総合ランキング TOP10",
                    description: "総合の平均評価ランキング",
                    activeKey: "total",
                }}
            />
        </AppLayout>
    );
}
