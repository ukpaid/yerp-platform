-- name: ListEWSProvincePredictionInputs :many
SELECT
    COALESCE(p.name, NULLIF(TRIM(ei.province), ''), 'Unknown')::text AS province,

    COUNT(*)::bigint AS total_incidents,

    COUNT(*) FILTER (
        WHERE ei.status = 'verified' OR ei.is_verified = TRUE
    )::bigint AS verified_incidents,

    COUNT(*) FILTER (
        WHERE ei.status = 'pending_verification'
    )::bigint AS pending_incidents,

    COUNT(*) FILTER (
        WHERE ei.risk_score >= 81
    )::bigint AS critical_incidents,

    COUNT(*) FILTER (
        WHERE ei.created_at >= NOW() - INTERVAL '7 days'
    )::bigint AS last_7_days,

    COUNT(*) FILTER (
        WHERE ei.created_at >= NOW() - INTERVAL '14 days'
        AND ei.created_at < NOW() - INTERVAL '7 days'
    )::bigint AS previous_7_days,

    COUNT(*) FILTER (
        WHERE ei.created_at >= NOW() - INTERVAL '30 days'
    )::bigint AS last_30_days,

    COALESCE(ROUND(AVG(ei.risk_score))::bigint, 0) AS avg_risk_score,

    COALESCE(ROUND(AVG(ei.confidence_score))::bigint, 0) AS avg_confidence_score
FROM ews_incidents ei
LEFT JOIN locations p ON p.id = ei.province_id
WHERE
    ei.is_verified = TRUE
    AND COALESCE(p.name, NULLIF(TRIM(ei.province), ''), '') <> ''
GROUP BY COALESCE(p.name, NULLIF(TRIM(ei.province), ''), 'Unknown')
ORDER BY avg_risk_score DESC, total_incidents DESC;
