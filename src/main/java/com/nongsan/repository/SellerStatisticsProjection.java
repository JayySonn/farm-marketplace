package com.nongsan.repository;

import java.math.BigDecimal;

public interface SellerStatisticsProjection {
    Integer getSellerId();
    Long getProductCount();
    Long getCompletedOrderCount();
    BigDecimal getCommissionTotal();
}
