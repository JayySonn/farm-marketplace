package com.nongsan.repository;

import com.nongsan.entity.DonHang;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;
import org.springframework.stereotype.Repository;

import java.util.List;

@Repository
public interface DonHangRepository extends JpaRepository<DonHang, Integer> {
    List<DonHang> findByMaNguoiMuaOrderByNgayDatDesc(Integer maNguoiMua);

    List<DonHang> findByMaNguoiMuaAndTrangThaiOrderByNgayDatDesc(Integer maNguoiMua, Integer trangThai);

    List<DonHang> findAllByOrderByNgayDatDesc();

    List<DonHang> findByTrangThaiOrderByNgayDatDesc(Integer trangThai);

    @Query("SELECT DISTINCT dh FROM DonHang dh " +
           "JOIN ChiTietDonHang ct ON dh.maDH = ct.maDH " +
           "JOIN NongSan ns ON ct.maNS = ns.maNS " +
           "WHERE ns.nongDan.maND = :sellerId " +
           "AND (:trangThai IS NULL OR dh.trangThai = :trangThai) " +
           "ORDER BY dh.ngayDat DESC")
    List<DonHang> findSellerOrders(@Param("sellerId") Integer sellerId, @Param("trangThai") Integer trangThai);

    @Query("SELECT COUNT(DISTINCT dh.maDH) FROM DonHang dh " +
           "JOIN ChiTietDonHang ct ON dh.maDH = ct.maDH " +
           "JOIN NongSan ns ON ct.maNS = ns.maNS " +
           "WHERE ns.nongDan.maND = :sellerId AND dh.trangThai = 0")
    long countSellerNewOrders(@Param("sellerId") Integer sellerId);
}
