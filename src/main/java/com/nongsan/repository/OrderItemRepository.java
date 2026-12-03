package com.nongsan.repository;

import com.nongsan.entity.OrderItem;
import com.nongsan.entity.OrderItemId;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;
import org.springframework.stereotype.Repository;

import java.util.List;

@Repository
public interface OrderItemRepository extends JpaRepository<OrderItem, OrderItemId> {
    List<OrderItem> findByMaDH(Integer maDH);

    @Query("SELECT ct FROM OrderItem ct " +
           "LEFT JOIN FETCH ct.nongSan ns LEFT JOIN FETCH ns.danhMuc " +
           "WHERE ct.maDH = :maDH")
    List<OrderItem> findByMaDHWithNongSanAndDanhMuc(@Param("maDH") Integer maDH);
}
