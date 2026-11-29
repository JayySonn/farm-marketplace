package com.nongsan.repository;

import com.nongsan.entity.DonHang;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;
import org.springframework.stereotype.Repository;

import java.util.List;

@Repository
public interface DonHangRepository extends JpaRepository<DonHang, Integer> {
    @Query("SELECT DISTINCT dh FROM DonHang dh " +
           "LEFT JOIN FETCH dh.chiTietDonHangs ct LEFT JOIN FETCH ct.nongSan " +
           "LEFT JOIN FETCH dh.nguoiMua " +
           "WHERE dh.maNguoiMua = :maNguoiMua ORDER BY dh.ngayDat DESC")
    List<DonHang> findByMaNguoiMuaOrderByNgayDatDesc(@Param("maNguoiMua") Integer maNguoiMua);

    @Query("SELECT DISTINCT dh FROM DonHang dh " +
           "LEFT JOIN FETCH dh.chiTietDonHangs ct LEFT JOIN FETCH ct.nongSan " +
           "LEFT JOIN FETCH dh.nguoiMua " +
           "WHERE dh.maNguoiMua = :maNguoiMua AND dh.trangThai = :trangThai " +
           "ORDER BY dh.ngayDat DESC")
    List<DonHang> findByMaNguoiMuaAndTrangThaiOrderByNgayDatDesc(
            @Param("maNguoiMua") Integer maNguoiMua,
            @Param("trangThai") Integer trangThai);

    @Query("SELECT dh FROM DonHang dh LEFT JOIN FETCH dh.nguoiMua ORDER BY dh.ngayDat DESC")
    List<DonHang> findAllWithNguoiMuaOrderByNgayDatDesc();

    @Query("SELECT dh FROM DonHang dh LEFT JOIN FETCH dh.nguoiMua " +
           "WHERE dh.trangThai = 3 ORDER BY dh.ngayDat DESC")
    List<DonHang> findCompletedWithNguoiMuaOrderByNgayDatDesc();

    List<DonHang> findAllByOrderByNgayDatDesc();

    List<DonHang> findByTrangThaiOrderByNgayDatDesc(Integer trangThai);

    @Query("SELECT DISTINCT dh FROM DonHang dh " +
           "JOIN FETCH dh.chiTietDonHangs ct " +
           "JOIN FETCH ct.nongSan ns " +
           "LEFT JOIN FETCH dh.nguoiMua " +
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
