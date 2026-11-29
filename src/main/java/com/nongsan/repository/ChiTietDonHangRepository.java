package com.nongsan.repository;

import com.nongsan.entity.ChiTietDonHang;
import com.nongsan.entity.ChiTietDonHangId;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;
import org.springframework.stereotype.Repository;

import java.util.List;

@Repository
public interface ChiTietDonHangRepository extends JpaRepository<ChiTietDonHang, ChiTietDonHangId> {
    List<ChiTietDonHang> findByMaDH(Integer maDH);

    @Query("SELECT ct FROM ChiTietDonHang ct " +
           "LEFT JOIN FETCH ct.nongSan ns LEFT JOIN FETCH ns.danhMuc " +
           "WHERE ct.maDH = :maDH")
    List<ChiTietDonHang> findByMaDHWithNongSanAndDanhMuc(@Param("maDH") Integer maDH);
}
