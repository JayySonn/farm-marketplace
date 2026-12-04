package com.nongsan.repository;

import com.nongsan.entity.FlashSale;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;
import org.springframework.stereotype.Repository;

import java.time.LocalDateTime;
import java.util.List;

@Repository
public interface FlashSaleRepository extends JpaRepository<FlashSale, Integer> {

    @Query("SELECT f FROM FlashSale f WHERE f.trangThai = 1 " +
           "AND :now BETWEEN f.thoiGianBatDau AND f.thoiGianKetThuc ORDER BY f.maFS DESC")
    List<FlashSale> findActiveFlashSales(@Param("now") LocalDateTime now);

    @Query("SELECT f FROM FlashSale f WHERE f.trangThai = 1 " +
           "AND :now BETWEEN f.thoiGianBatDau AND f.thoiGianKetThuc " +
           "AND EXISTS (SELECT i.maFS FROM FlashSaleItem i WHERE i.maFS = f.maFS) " +
           "ORDER BY f.maFS DESC")
    List<FlashSale> findActiveFlashSalesWithItems(@Param("now") LocalDateTime now);
}
