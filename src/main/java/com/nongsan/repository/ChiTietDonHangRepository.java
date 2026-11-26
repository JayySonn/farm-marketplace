package com.nongsan.repository;

import com.nongsan.entity.ChiTietDonHang;
import com.nongsan.entity.ChiTietDonHangId;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.stereotype.Repository;

import java.util.List;

@Repository
public interface ChiTietDonHangRepository extends JpaRepository<ChiTietDonHang, ChiTietDonHangId> {
    List<ChiTietDonHang> findByMaDH(Integer maDH);
}
